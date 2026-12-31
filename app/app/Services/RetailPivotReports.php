<?php

namespace App\Services;

use OpenSpout\Writer\XLSX\Writer;

/** Native PivotTable reports; source capture and display summaries share the exact exported rows.
 * @phpstan-type PivotMeasure array{field:string,caption:string,type:string}
 * @phpstan-type PivotSpec array{name:string,sheet:string,title:string,source:string,rows:list<string>,pages:list<string>,totals:bool,values:list<PivotMeasure>}
 * @phpstan-type PivotRow array{keys:list<array{type:string,value:string}>,amounts:list<int>}
 * @phpstan-type PivotReport array{spec:PivotSpec,cache:RetailPivotCache,sheet:int,rows:list<PivotRow>}
 */
class RetailPivotReports
{
    public const SPECS = [
        ['name' => 'PV_Ventas_Dia', 'sheet' => 'Ventas_dia', 'title' => 'Ventas por día', 'source' => 'ventas', 'rows' => ['Día'], 'pages' => ['Almacén', 'Cajero'], 'totals' => true,
            'values' => [['field' => 'Venta', 'caption' => 'Ventas', 'type' => 'count'], ['field' => 'Total S/', 'caption' => 'Venta bruta S/', 'type' => 'money'], ['field' => 'Devuelto S/', 'caption' => 'Devoluciones S/', 'type' => 'money'], ['field' => 'Neto S/', 'caption' => 'Venta neta S/', 'type' => 'money']]],
        ['name' => 'PV_Ventas_Producto', 'sheet' => 'Ventas_producto', 'title' => 'Ventas por producto', 'source' => 'detalle_ventas', 'rows' => ['Producto (SKU)', 'Unidad'], 'pages' => ['Día', 'Almacén', 'Cajero'], 'totals' => false,
            'values' => [['field' => 'Cantidad', 'caption' => 'Cant. vendida', 'type' => 'quantity'], ['field' => 'Devuelto', 'caption' => 'Cant. devuelta', 'type' => 'quantity'], ['field' => 'Cantidad neta', 'caption' => 'Cant. neta', 'type' => 'quantity'], ['field' => 'Importe S/', 'caption' => 'Importe vendido S/', 'type' => 'money'], ['field' => 'Devuelto S/', 'caption' => 'Importe devuelto S/', 'type' => 'money'], ['field' => 'Neto S/', 'caption' => 'Importe neto S/', 'type' => 'money']]],
        ['name' => 'PV_Ventas_Cajero', 'sheet' => 'Ventas_cajero', 'title' => 'Ventas por cajero', 'source' => 'ventas', 'rows' => ['Cajero'], 'pages' => ['Día', 'Almacén'], 'totals' => true,
            'values' => [['field' => 'Venta', 'caption' => 'Ventas', 'type' => 'count'], ['field' => 'Total S/', 'caption' => 'Venta bruta S/', 'type' => 'money'], ['field' => 'Devuelto S/', 'caption' => 'Devoluciones S/', 'type' => 'money'], ['field' => 'Neto S/', 'caption' => 'Venta neta S/', 'type' => 'money']]],
    ];

    /** @var array<string,RetailPivotCache> */
    private array $caches = [];

    /** @var array<string,array<string,array{keys:list<array{type:string,value:string}>,amounts:list<int>}>> */
    private array $groups = [];

    /** @var list<PivotReport> */
    private array $reports = [];

    public function __construct(private string $folder) {}

    /** @param list<string> $headers
     * @param  list<mixed>  $values
     */
    public function capture(string $source, array $headers, array $values): void
    {
        if (! in_array($source, ['ventas', 'detalle_ventas'], true)) {
            return;
        }
        if (! isset($this->caches[$source])) {
            $this->start($source, $headers);
        }
        $normalized = $this->caches[$source]->add($values);
        foreach (self::SPECS as $spec) {
            if ($spec['source'] !== $source) {
                continue;
            }
            $keys = [];
            foreach ($spec['rows'] as $field) {
                $keys[] = $normalized[$this->caches[$source]->field($field)];
            }
            $key = json_encode($keys, JSON_THROW_ON_ERROR);
            $name = $spec['name'];
            if (! isset($this->groups[$name][$key])) {
                $this->groups[$name][$key] = ['keys' => $keys, 'amounts' => array_fill(0, count($spec['values']), 0)];
            }
            $amounts = [];
            foreach ($spec['values'] as $index => $measure) {
                $value = $values[$this->caches[$source]->field($measure['field'])];
                $amount = $measure['type'] === 'count' ? ($value === '' || $value === null ? 0 : 1) : (int) round((float) $value * ($measure['type'] === 'money' ? 100 : 1000));
                $amounts[] = $this->groups[$name][$key]['amounts'][$index] + $amount;
            }
            $this->groups[$name][$key]['amounts'] = $amounts;
        }
    }

    /** @param list<string> $headers */
    public function start(string $source, array $headers): void
    {
        if (! in_array($source, ['ventas', 'detalle_ventas'], true) || isset($this->caches[$source])) {
            return;
        }
        $axes = [];
        foreach (self::SPECS as $spec) {
            if ($spec['source'] === $source) {
                $axes = [...$axes, ...$spec['rows'], ...$spec['pages']];
            }
        }
        $this->caches[$source] = new RetailPivotCache('SAS_'.$source, $headers, array_values(array_unique($axes)), $this->folder);
    }

    public function render(Writer $writer, string $company, string $context): void
    {
        // Excel tables keep one blank data row when empty; mirror that row in the cache.
        // COUNT(Venta) remains zero and no sale is fabricated.
        foreach ($this->caches as $cache) {
            if ($cache->count === 0) {
                $cache->add(array_fill(0, count($cache->headers), null));
            }
        }
        foreach (self::SPECS as $spec) {
            $sheet = $writer->addNewSheetAndMakeItCurrent();
            $sheet->setName($spec['sheet']);
            $rows = array_values($this->groups[$spec['name']] ?? []);
            usort($rows, fn ($a, $b) => $a['keys'] <=> $b['keys']);
            app(RetailPivotView::class)->write($writer, $sheet, $spec, $rows, $company, $context);
            $this->reports[] = ['spec' => $spec, 'cache' => $this->caches[$spec['source']], 'sheet' => $sheet->getIndex() + 1, 'rows' => $rows];
        }
    }

    public function apply(string $file): void
    {
        app(RetailPivotPackage::class)->write($file, $this->reports);
    }
}
