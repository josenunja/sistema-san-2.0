<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use OpenSpout\Common\Helper\Escaper\XLSX;
use RuntimeException;

/** Bounded-memory, literal-only source records for a local worksheet PivotCache. */
class RetailPivotCache
{
    public const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    /** @var resource */
    private $stream;

    /** @var list<string> */
    private array $files = [];

    /** @var array<int,array<string,int>> */
    private array $lookup = [];

    /** @var array<int,list<array{type:string,value:string}>> */
    private array $items = [];

    /** @var array<int,string> */
    private array $types = [];

    /** @var array<int,bool> */
    private array $nonblank = [];

    /** @var array<int,bool> */
    private array $blank = [];

    public int $count = 0;

    /** @param list<string> $headers
     * @param  list<string>  $axes
     */
    public function __construct(public string $name, public array $headers, array $axes, private string $folder)
    {
        $file = $this->temp();
        $stream = fopen($file, 'wb');
        if ($stream === false) {
            throw new RuntimeException('No se pudo preparar el análisis de ventas.');
        }
        $this->stream = $stream;
        foreach ($headers as $index => $header) {
            $this->types[$index] = in_array($header, ['Día', 'Fecha'], true) ? 'd' : 's';
            if (in_array($header, $axes, true)) {
                $this->lookup[$index] = [];
                $this->items[$index] = [];
            }
        }
    }

    /** @param list<mixed> $values
     * @return list<array{type:string,value:string}>
     */
    public function add(array $values): array
    {
        $normalized = [];
        $record = '<r>';
        foreach ($this->headers as $index => $header) {
            $item = self::normalize($header, $values[$index]);
            $normalized[] = $item;
            if ($item['type'] !== 'm') {
                $this->types[$index] = $item['type'];
                $this->nonblank[$index] = true;
            } else {
                $this->blank[$index] = true;
            }
            if (isset($this->lookup[$index])) {
                $key = $item['type'].':'.$item['value'];
                if (! array_key_exists($key, $this->lookup[$index])) {
                    $this->lookup[$index][$key] = count($this->items[$index]);
                    $this->items[$index][] = $item;
                }
                $record .= '<x v="'.$this->lookup[$index][$key].'"/>';
            } else {
                $record .= self::itemXml($item);
            }
        }
        $record .= '</r>';
        if (fwrite($this->stream, $record) !== strlen($record)) {
            throw new RuntimeException('No se pudo guardar el análisis.');
        }
        $this->count++;

        return $normalized;
    }

    /** @return list<array{type:string,value:string}> */
    public function items(int $field): array
    {
        return $this->items[$field] ?? [];
    }

    public function field(string $name): int
    {
        $index = array_search($name, $this->headers, true);
        if ($index === false) {
            throw new RuntimeException('Falta el campo del análisis: '.$name);
        }

        return $index;
    }

    public function definition(int $moneyFormat, int $dateFormat): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?><pivotCacheDefinition xmlns="'.self::NS.'" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:id="rIdRecords" refreshOnLoad="1" enableRefresh="1" saveData="1" createdVersion="3" refreshedVersion="3" minRefreshableVersion="3" recordCount="'.$this->count.'"><cacheSource type="worksheet"><worksheetSource name="'.self::escape($this->name).'"/></cacheSource><cacheFields count="'.count($this->headers).'">';
        foreach ($this->headers as $index => $header) {
            $type = isset($this->nonblank[$index]) ? $this->types[$index] : 'm';
            $format = $type === 'd' ? $dateFormat : (str_contains($header, 'S/') ? $moneyFormat : 0);
            $xml .= '<cacheField name="'.self::escape($header).'" numFmtId="'.$format.'"><sharedItems';
            if ($type === 'm') {
                $xml .= ' containsNonDate="0" containsString="0"';
            }
            if ($type === 'd') {
                $xml .= ' containsSemiMixedTypes="0" containsNonDate="0" containsDate="1" containsString="0"';
            }
            if ($type === 'n') {
                $xml .= ' containsSemiMixedTypes="0" containsString="0" containsNumber="1"';
            }
            $list = $this->items($index);
            if (isset($this->blank[$index])) {
                $xml .= ' containsBlank="1"';
            }
            $xml .= ' count="'.count($list).'">';
            foreach ($list as $item) {
                $xml .= self::itemXml($item);
            }
            $xml .= '</sharedItems></cacheField>';
        }

        return $xml.'</cacheFields></pivotCacheDefinition>';
    }

    public function records(): string
    {
        fflush($this->stream);
        $target = $this->temp();
        $out = fopen($target, 'wb');
        $in = fopen($this->files[0], 'rb');
        if ($out === false || $in === false) {
            throw new RuntimeException('No se pudo completar el análisis.');
        }
        try {
            $header = '<?xml version="1.0" encoding="UTF-8"?><pivotCacheRecords xmlns="'.self::NS.'" count="'.$this->count.'">';
            if (fwrite($out, $header) !== strlen($header) || stream_copy_to_stream($in, $out) === false || fwrite($out, '</pivotCacheRecords>') !== 20) {
                throw new RuntimeException('No se pudo escribir la caché dinámica.');
            }
        } finally {
            fclose($in);
            fclose($out);
        }

        return $target;
    }

    public static function escape(string $value): string
    {
        return (new XLSX)->escape($value);
    }

    /** @param array{type:string,value:string} $item */
    public static function itemXml(array $item): string
    {
        return $item['type'] === 'm' ? '<m/>' : '<'.$item['type'].' v="'.self::escape($item['value']).'"/>';
    }

    /** @return array{type:string,value:string} */
    private static function normalize(string $header, mixed $value): array
    {
        if ($value === null || $value === '') {
            return ['type' => 'm', 'value' => ''];
        }
        if ($value instanceof DateTimeInterface) {
            return ['type' => 'd', 'value' => $value->format('Y-m-d\TH:i:s')];
        }
        if (in_array($header, ['Día', 'Fecha'], true) && is_string($value)) {
            $date = DateTimeImmutable::createFromFormat($header === 'Día' ? '!Y-m-d' : '!d/m/Y H:i:s', $value, new DateTimeZone('UTC'));
            if ($date !== false) {
                return ['type' => 'd', 'value' => $date->format('Y-m-d\TH:i:s')];
            }
        }
        if (is_int($value) || is_float($value)) {
            return ['type' => 'n', 'value' => json_encode($value, JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR)];
        }

        return ['type' => 's', 'value' => (string) $value];
    }

    private function temp(): string
    {
        $file = tempnam($this->folder, 'pivot-');
        if ($file === false) {
            throw new RuntimeException('No se pudo preparar la caché dinámica.');
        }
        $this->files[] = $file;

        return $file;
    }

    public function __destruct()
    {
        if (is_resource($this->stream)) {
            fclose($this->stream);
        }
        foreach ($this->files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }
}
