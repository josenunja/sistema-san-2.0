<?php

namespace App\Services;

use DOMDocument;
use RuntimeException;
use ZipArchive;

/** Add native Excel tables to OpenSpout's streamed output without loading worksheet bodies into memory. */
class RetailExcelTables
{
    private const MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const REL = 'http://schemas.openxmlformats.org/package/2006/relationships';

    /** @param list<array{sheet:int,name:string,headers:list<string>,count:int,sums:array<non-negative-int,int>}> $tables */
    public function apply(string $file, array $tables): void
    {
        $zip = new ZipArchive;
        if ($zip->open($file) !== true) {
            throw new RuntimeException('No se pudo preparar el formato de Excel.');
        }
        $temporary = [];
        $closed = false;
        try {
            $types = $this->xml($this->entry($zip, '[Content_Types].xml'));
            foreach ($tables as $index => $table) {
                $id = $index + 1;
                $rows = max(1, $table['count']);
                $lastColumn = $this->column(count($table['headers']) + 1);
                $end = RetailExcelLayout::HEADER_ROW + $rows;
                $doc = new DOMDocument('1.0', 'UTF-8');
                $root = $doc->createElementNS(self::MAIN, 'table');
                $doc->appendChild($root);
                foreach (['id' => (string) $id, 'name' => $table['name'], 'displayName' => $table['name'], 'ref' => 'B7:'.$lastColumn.($end + 1), 'totalsRowCount' => '1', 'totalsRowShown' => '1'] as $key => $value) {
                    $root->setAttribute($key, $value);
                }
                $filter = $doc->createElementNS(self::MAIN, 'autoFilter');
                $filter->setAttribute('ref', 'B7:'.$lastColumn.$end);
                $root->appendChild($filter);
                $columns = $doc->createElementNS(self::MAIN, 'tableColumns');
                $columns->setAttribute('count', (string) count($table['headers']));
                foreach ($table['headers'] as $column => $header) {
                    $node = $doc->createElementNS(self::MAIN, 'tableColumn');
                    $node->setAttribute('id', (string) ($column + 1));
                    $node->setAttribute('name', $header);
                    if ($column === 0) {
                        $node->setAttribute('totalsRowLabel', 'Filas visibles');
                    } elseif (isset($table['sums'][$column])) {
                        $node->setAttribute('totalsRowFunction', 'sum');
                    } elseif ($column === 1) {
                        $node->setAttribute('totalsRowFunction', 'custom');
                        $formula = $doc->createElementNS(self::MAIN, 'totalsRowFormula');
                        $formula->appendChild($doc->createTextNode('SUBTOTAL(103,'.$table['name'].'['.$table['headers'][0].'])'));
                        $node->appendChild($formula);
                    }
                    $columns->appendChild($node);
                }
                $root->appendChild($columns);
                $style = $doc->createElementNS(self::MAIN, 'tableStyleInfo');
                foreach (['name' => 'TableStyleMedium4', 'showFirstColumn' => '0', 'showLastColumn' => '0', 'showRowStripes' => '1', 'showColumnStripes' => '0'] as $key => $value) {
                    $style->setAttribute($key, $value);
                }
                $root->appendChild($style);
                $this->put($zip, 'xl/tables/table'.$id.'.xml', $doc->saveXML());
                $override = $types->createElementNS('http://schemas.openxmlformats.org/package/2006/content-types', 'Override');
                $override->setAttribute('PartName', '/xl/tables/table'.$id.'.xml');
                $override->setAttribute('ContentType', 'application/vnd.openxmlformats-officedocument.spreadsheetml.table+xml');
                $types->documentElement->appendChild($override);

                $relationshipFile = 'xl/worksheets/_rels/sheet'.$table['sheet'].'.xml.rels';
                $existing = $zip->getFromName($relationshipFile);
                $relationships = $this->xml($existing !== false ? $existing : '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="'.self::REL.'"/>');
                $relationship = $relationships->createElementNS(self::REL, 'Relationship');
                $relationship->setAttribute('Id', 'rIdRetailTable');
                $relationship->setAttribute('Type', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/table');
                $relationship->setAttribute('Target', '../tables/table'.$id.'.xml');
                $relationships->documentElement->appendChild($relationship);
                $this->put($zip, $relationshipFile, $relationships->saveXML());

                $worksheet = 'xl/worksheets/sheet'.$table['sheet'].'.xml';
                $stream = $zip->getStream($worksheet);
                $temp = tempnam(dirname($file), 'table-');
                if ($stream === false || $temp === false) {
                    throw new RuntimeException('No se pudo completar la tabla de Excel.');
                }
                $temporary[] = $temp;
                $output = fopen($temp, 'wb');
                if ($output === false) {
                    fclose($stream);
                    throw new RuntimeException('No se pudo completar la tabla de Excel.');
                }
                try {
                    $tail = '';
                    while (! feof($stream)) {
                        $chunk = fread($stream, 65536);
                        if ($chunk === false) {
                            throw new RuntimeException('No se pudo leer la hoja de Excel.');
                        }
                        $tail .= $chunk;
                        if (strlen($tail) > 1024) {
                            $body = substr($tail, 0, -1024);
                            if (fwrite($output, $body) !== strlen($body)) {
                                throw new RuntimeException('No se pudo escribir la hoja de Excel.');
                            }
                            $tail = substr($tail, -1024);
                        }
                    }
                    // OpenSpout emits no extLst. tableParts is the final worksheet element per ECMA-376.
                    $parts = '<tableParts count="1"><tablePart xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:id="rIdRetailTable"/></tableParts>';
                    $tail = str_replace('</worksheet>', $parts.'</worksheet>', $tail, $replaced);
                    if ($replaced !== 1 || fwrite($output, $tail) !== strlen($tail)) {
                        throw new RuntimeException('La estructura de la hoja Excel requiere revisión.');
                    }
                } finally {
                    fclose($stream);
                    fclose($output);
                }
                if (! $zip->addFile($temp, $worksheet)) {
                    throw new RuntimeException('No se pudo guardar la tabla de Excel.');
                }
            }
            $this->put($zip, '[Content_Types].xml', $types->saveXML());
            $workbook = $this->xml($this->entry($zip, 'xl/workbook.xml'));
            $calculation = $workbook->createElementNS(self::MAIN, 'calcPr');
            foreach (['calcMode' => 'autoNoTable', 'fullCalcOnLoad' => '1', 'forceFullCalc' => '1', 'iterate' => '1', 'iterateCount' => '100', 'iterateDelta' => '0.001'] as $key => $value) {
                $calculation->setAttribute($key, $value);
            }
            $workbook->documentElement->appendChild($calculation);
            $this->put($zip, 'xl/workbook.xml', $workbook->saveXML());
            if (! $zip->close()) {
                throw new RuntimeException('No se pudo finalizar el archivo Excel.');
            }
            $closed = true;
        } finally {
            // Keep addFile sources alive until libzip finishes writing the archive.
            if (! $closed) {
                $zip->close();
            }
            foreach ($temporary as $temp) {
                if (is_file($temp)) {
                    unlink($temp);
                }
            }
        }
    }

    private function xml(string $content): DOMDocument
    {
        $xml = new DOMDocument;
        if (! $xml->loadXML($content, LIBXML_NONET)) {
            throw new RuntimeException('XML de Excel no válido.');
        }

        return $xml;
    }

    private function entry(ZipArchive $zip, string $path): string
    {
        $content = $zip->getFromName($path);
        if ($content === false) {
            throw new RuntimeException('Falta una parte del libro Excel.');
        }

        return $content;
    }

    private function put(ZipArchive $zip, string $path, string|false $xml): void
    {
        if ($xml === false || ! $zip->addFromString($path, $xml)) {
            throw new RuntimeException('No se pudo escribir una parte del libro Excel.');
        }
    }

    private function column(int $column): string
    {
        $result = '';
        while ($column > 0) {
            $column--;
            $result = chr(65 + $column % 26).$result;
            $column = intdiv($column, 26);
        }

        return $result;
    }
}
