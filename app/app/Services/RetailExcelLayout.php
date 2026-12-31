<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderName;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\BorderWidth;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\Common\Entity\Sheet;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;

/** Presentation only: all data and authorization remain in RetailExcel's RLS transaction. */
class RetailExcelLayout
{
    public const HEADER_ROW = 7;

    public const MONEY = '"S/ "#,##0.00;[Red]("S/ "#,##0.00);"S/ "0.00';

    public const TITLES = [
        'resumen' => 'Resumen del negocio', 'productos' => 'Productos y precios', 'almacenes' => 'Almacenes y tiendas',
        'inventario' => 'Inventario por ubicación', 'valorizacion' => 'Valorización del inventario', 'proveedores' => 'Proveedores',
        'clientes' => 'Clientes', 'compras' => 'Compras de mercadería', 'recepciones' => 'Ingresos al almacén',
        'traslados' => 'Traslados entre ubicaciones', 'lotes' => 'Lotes y vencimientos', 'kardex' => 'Kardex de productos',
        'ventas' => 'Ventas y comprobantes', 'detalle_ventas' => 'Detalle de productos vendidos', 'pagos' => 'Pagos registrados',
        'creditos' => 'Cuentas por cobrar', 'devoluciones' => 'Devoluciones de productos', 'reembolsos' => 'Reembolsos',
        'caja' => 'Turnos y arqueos de caja', 'movimientos_caja' => 'Ingresos y retiros de efectivo',
    ];

    /** @var list<array{sheet:int,name:string,headers:list<string>,count:int,sums:array<non-negative-int,int>}> */
    private array $tables = [];

    private Style $body;

    public function __construct(private Writer $writer, private string $company, private string $period)
    {
        $this->body = new Style(fontSize: 10, fontName: 'Helvetica Neue', fontColor: '203536', cellVerticalAlignment: CellVerticalAlignment::CENTER);
    }

    /** @param list<string> $headers */
    public function begin(Sheet $sheet, string $scope, array $headers): void
    {
        $sheet->setSheetView(new SheetView(showGridLines: false, freezeRow: $scope === 'resumen' ? 0 : 8, freezeColumn: $scope === 'resumen' ? 'A' : 'C'));
        if ($scope !== 'resumen') {
            $sheet->setPrintTitleRows('$1:$7');
        }
        $sheet->setColumnWidth(2, 1);
        foreach ($headers as $index => $header) {
            $sheet->setColumnWidth($this->width($scope, $header), $index + 2);
        }
        $this->writer->addRow(new Row([]));
        $rule = new Border(new BorderPart(BorderName::BOTTOM, 'A8CCC5', BorderWidth::THIN));
        $title = $this->body->withFontSize(14)->withFontBold(true)->withBorder($rule);
        $cells = [];
        foreach ($headers as $index => $header) {
            $cells[$index + 1] = Cell::fromValue($index === 0 ? self::TITLES[$scope] : '', $title, detectFormulas: false);
        }
        $this->writer->addRow(new Row($cells, height: 24));
        $this->writer->addRow(Row::fromValuesWithStyle([null, ucfirst($scope), $this->company], $this->body->withFontColor('546C68'), detectFormulas: false)->withHeight(16));
        $this->writer->addRow(new Row([]));
        $context = 'Generado: '.now('America/Lima')->format('d/m/Y H:i').' (Lima). '.$this->period;
        $this->writer->addRow(Row::fromValuesWithStyle([null, $context], $this->body->withFontItalic(true), detectFormulas: false)->withHeight(16));
        $this->writer->addRow(new Row([], height: 6));
        $headerStyle = $this->body->withFontBold(true)->withFontColor('FFFFFF')->withBackgroundColor('087F78')->withCellAlignment(CellAlignment::CENTER)->withShouldWrapText(true);
        $cells = [];
        foreach ($headers as $index => $header) {
            $cells[$index + 1] = Cell::fromValue($header, $headerStyle, detectFormulas: false);
        }
        $this->writer->addRow(new Row($cells, height: 30));
        if ($scope !== 'resumen') {
            $sums = [];
            foreach ($headers as $index => $header) {
                if ($this->canSum($header)) {
                    $sums[$index] = 0;
                }
            }
            $this->tables[] = ['sheet' => $sheet->getIndex() + 1, 'name' => 'SAS_'.$scope, 'headers' => $headers, 'count' => 0, 'sums' => $sums];
        }
    }

    /** @param list<string> $headers
     * @param  list<mixed>  $values
     * @return list<mixed>
     */
    public function record(string $scope, array $headers, array $values): array
    {
        $table = array_key_last($this->tables);
        $number = $table === null || $scope === 'resumen' ? 0 : $this->tables[$table]['count'];
        $base = $this->body->withBackgroundColor($number % 2 === 0 ? 'FFFFFF' : 'F0F7F5');
        $unitIndex = array_search('Unidad', $headers, true);
        $fractional = $unitIndex !== false && in_array($values[$unitIndex], ['kg', 'l', 'm'], true);
        $cells = [];
        $lines = 1;
        foreach ($values as $index => $value) {
            $header = $headers[$index];
            if (is_string($value) && in_array($header, ['Medio', 'Estado', 'Condición', 'Operación', 'Tipo'], true)) {
                $value = [
                    'cash' => 'Efectivo', 'yape' => 'Yape', 'plin' => 'Plin', 'bcp' => 'BCP', 'card' => 'Tarjeta', 'transfer' => 'Transferencia', 'voucher' => 'Vale / voucher',
                    'verified' => 'Verificado', 'pending' => 'Pendiente', 'rejected' => 'Rechazado', 'confirmed' => 'Confirmada', 'draft' => 'Borrador', 'closed' => 'Cerrada',
                    'ticket' => 'Nota de venta', 'boleta' => 'Boleta', 'factura' => 'Factura', 'available' => 'Apto para venta', 'damaged' => 'Dañado',
                    'receipt' => 'Recepción', 'sale' => 'Venta', 'reserve' => 'Reserva', 'release' => 'Liberación', 'return' => 'Devolución',
                    'transfer_out' => 'Traslado enviado', 'transfer_in' => 'Traslado recibido', 'block' => 'Bloqueo', 'unblock' => 'Desbloqueo', 'damage' => 'Daño',
                    'inventory_gain' => 'Aumento por conteo', 'inventory_loss' => 'Pérdida por conteo', 'purchase_reversal' => 'Reverso de recepción',
                ][$value] ?? $value;
            }
            $style = $base;
            if ($value instanceof FormulaCell) {
                $cells[$index + 1] = $value->withStyle($base->withFontBold(true)->withFontColor('087F78')->withFormat(str_contains((string) $values[0], 'S/') ? self::MONEY : '#,##0')->withCellAlignment(CellAlignment::RIGHT));

                continue;
            }
            if ($this->isDate($header) && is_string($value) && $value !== '') {
                $date = DateTimeImmutable::createFromFormat(strlen($value) === 10 ? '!Y-m-d' : '!d/m/Y H:i:s', $value, new DateTimeZone('UTC'));
                if ($date !== false) {
                    $value = $date;
                    $style = $style->withFormat(in_array($header, ['Vencimiento', 'Día'], true) ? 'dd/mm/yyyy' : 'dd/mm/yyyy hh:mm')->withCellAlignment(CellAlignment::RIGHT);
                }
            } elseif (is_int($value) || is_float($value)) {
                if ($this->isIdentifier($header)) {
                    $value = (string) $value;
                    $style = $style->withFormat('@');
                } else {
                    $money = str_contains($header, 'S/') || ($scope === 'resumen' && str_contains((string) $values[0], 'S/'));
                    $style = $style->withFormat($money ? self::MONEY : ($fractional ? '#,##0.000' : '#,##0'))->withCellAlignment(CellAlignment::RIGHT);
                    if ($table !== null && $scope !== 'resumen' && $this->canSum($header)) {
                        $this->tables[$table]['sums'][$index] = ($this->tables[$table]['sums'][$index] ?? 0) + (int) round($value * 100);
                    }
                }
            } elseif (is_string($value)) {
                $style = $style->withShouldWrapText(true);
                if ($this->isIdentifier($header)) {
                    $style = $style->withFormat('@');
                }
                $lines = max($lines, (int) ceil(mb_strwidth($value) / max(8, $this->width($scope, $header) - 3)));
            }
            $cells[$index + 1] = Cell::fromValue($value, $style, detectFormulas: false);
        }
        $this->writer->addRow(new Row($cells, height: max(14, 14 * $lines)));
        if ($table !== null && $scope !== 'resumen') {
            $this->tables[$table]['count']++;
        }

        return array_values(array_map(fn (Cell $cell) => $cell->getValue(), $cells));
    }

    public function finish(string $scope): void
    {
        if ($scope === 'resumen') {
            return;
        }
        $last = array_key_last($this->tables);
        if ($last === null) {
            throw new \LogicException('Abre la tabla antes de cerrarla.');
        }
        $table = $this->tables[$last];
        if ($table['count'] === 0) {
            $this->writer->addRow(Row::fromValues([null, ...array_fill(0, count($table['headers']), null)], detectFormulas: false)->withHeight(14));
        }
        $style = $this->body->withFontBold(true)->withBackgroundColor('DAEBE6');
        $cells = [1 => Cell::fromValue('Filas visibles', $style, detectFormulas: false)];
        $cells[2] = new FormulaCell('=SUBTOTAL(103,'.$table['name'].'['.$table['headers'][0].'])', $table['count'], $style->withCellAlignment(CellAlignment::RIGHT)->withFormat('#,##0'));
        foreach ($table['sums'] as $index => $cents) {
            $cells[$index + 1] = new FormulaCell('=SUBTOTAL(109,'.$table['name'].'['.$table['headers'][$index].'])', $cents / 100, $style->withFormat(self::MONEY)->withCellAlignment(CellAlignment::RIGHT));
        }
        ksort($cells);
        $this->writer->addRow(new Row($cells, height: 20));
    }

    /** @return list<array{sheet:int,name:string,headers:list<string>,count:int,sums:array<non-negative-int,int>}> */
    public function tables(): array
    {
        return $this->tables;
    }

    private function isDate(string $header): bool
    {
        return in_array($header, ['Fecha', 'Día', 'Fecha de venta', 'Vencimiento', 'Apertura', 'Cierre'], true);
    }

    private function isIdentifier(string $header): bool
    {
        return in_array($header, ['SKU', 'Código de barras', 'DNI/RUC', 'Documento / referencia', 'Almacén', 'Proveedor', 'Cliente', 'Venta', 'Compra', 'Recepción', 'Traslado', 'Lote interno', 'Movimiento', 'Pago', 'Devolución', 'Reembolso', 'Caja', 'Usuario'], true);
    }

    private function canSum(string $header): bool
    {
        return str_contains($header, 'S/') && ! preg_match('/Precio|unitario|por unidad|promedio/u', $header);
    }

    private function width(string $scope, string $header): float
    {
        if ($scope === 'resumen') {
            return $header === 'Indicador' ? 59 : 77;
        }
        if ($header === 'Venta') {
            return 39;
        }
        if (in_array($header, ['Producto', 'Nombre', 'Cliente', 'Motivo', 'Referencia', 'Documento / referencia', 'Estado del costo', 'Contacto', 'Dirección'], true)) {
            return 38;
        }
        if ($this->isDate($header)) {
            return 23;
        }
        if (str_contains($header, 'S/')) {
            return 23;
        }
        if (in_array($header, ['Unidad', 'Usuario'], true)) {
            return 12;
        }

        return 25;
    }
}
