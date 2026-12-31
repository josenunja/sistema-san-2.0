<?php

namespace App\Services;

use DateTimeImmutable;
use OpenSpout\Common\Entity\Cell;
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

/** Cached display cells; the associated native PivotTable remains editable and refreshable.
 * @phpstan-import-type PivotSpec from RetailPivotReports
 * @phpstan-import-type PivotRow from RetailPivotReports
 */
class RetailPivotView
{
    /** @param PivotSpec $spec
     * @param  list<PivotRow>  $rows
     */
    public function write(Writer $writer, Sheet $sheet, array $spec, array $rows, string $company, string $context): void
    {
        $style = new Style(fontName: 'Helvetica Neue', fontSize: 10, fontColor: '203536', cellVerticalAlignment: CellVerticalAlignment::CENTER);
        $labels = [...$spec['rows'], ...array_column($spec['values'], 'caption')];
        $width = count($labels);
        $sheet->setSheetView(new SheetView(showGridLines: false, freezeRow: 15, freezeColumn: 'C'));
        $sheet->setPrintTitleRows('$1:$14');
        $sheet->setColumnWidth(2, 1);
        $sheet->setColumnWidth($spec['source'] === 'detalle_ventas' ? 60 : 44, 2);
        if (count($spec['rows']) > 1) {
            $sheet->setColumnWidth(12, 3);
        }
        for ($column = count($spec['rows']) + 2; $column <= $width + 1; $column++) {
            $sheet->setColumnWidth(23, $column);
        }
        $writer->addRow(new Row([]));
        $rule = new Border(new BorderPart(BorderName::BOTTOM, 'A8CCC5', BorderWidth::THIN));
        $title = $style->withFontSize(14)->withFontBold(true)->withBorder($rule);
        $cells = [];
        for ($index = 1; $index <= $width; $index++) {
            $cells[$index] = Cell::fromValue($index === 1 ? $spec['title'] : '', $title, detectFormulas: false);
        }
        $writer->addRow(new Row($cells, height: 24));
        $writer->addRow(Row::fromValuesWithStyle([null, $spec['sheet'], $company], $style->withFontColor('546C68'), detectFormulas: false)->withHeight(16));
        $writer->addRow(new Row([]));
        $writer->addRow(Row::fromValuesWithStyle([null, $context], $style->withFontItalic(true), detectFormulas: false)->withHeight(16));
        $writer->addRow(new Row([]));
        $note = $spec['source'] === 'detalle_ventas' ? 'Mercadería por SKU y unidad. No se totalizan cantidades de unidades distintas.' : 'Ventas confirmadas por fecha de venta (Lima). Cajero: quien registró la venta.';
        $writer->addRow(Row::fromValuesWithStyle([null, $note], $style->withFontColor('546C68'), detectFormulas: false)->withHeight(16));
        $pageStart = 12 - count($spec['pages']);
        for ($row = 8; $row < 13; $row++) {
            $field = $spec['pages'][$row - $pageStart] ?? null;
            $writer->addRow($field !== null ? Row::fromValuesWithStyle([null, $field, '(Todos)'], $style, detectFormulas: false)->withHeight(18) : new Row([]));
        }
        $header = $style->withBackgroundColor('087F78')->withFontColor('FFFFFF')->withFontBold(true)->withCellAlignment(CellAlignment::CENTER)->withShouldWrapText(true);
        $captionCells = [];
        for ($index = 0; $index < $width; $index++) {
            $captionCells[$index + 1] = Cell::fromValue($index === count($spec['rows']) ? 'Importes' : '', $header, detectFormulas: false);
        }
        $writer->addRow(new Row($captionCells, height: 20));
        $cells = [];
        foreach ($labels as $index => $label) {
            $cells[$index + 1] = Cell::fromValue($label, $header, detectFormulas: false);
        }
        $writer->addRow(new Row($cells, height: 30));
        $totals = array_fill(0, count($spec['values']), 0);
        foreach ($rows as $number => $row) {
            $base = $style->withBackgroundColor($number % 2 === 0 ? 'FFFFFF' : 'F0F7F5');
            $cells = [];
            foreach ($row['keys'] as $index => $key) {
                $value = $key['type'] === 'd' ? new DateTimeImmutable($key['value']) : $key['value'];
                $cells[$index + 1] = Cell::fromValue($value, $base->withShouldWrapText(true)->withFormat($key['type'] === 'd' ? 'dd/mm/yyyy' : '@'), detectFormulas: false);
            }
            foreach ($row['amounts'] as $index => $amount) {
                $measure = $spec['values'][$index];
                $totals[$index] += $amount;
                $value = $measure['type'] === 'count' ? $amount : $amount / ($measure['type'] === 'money' ? 100 : 1000);
                $cells[count($row['keys']) + $index + 1] = Cell::fromValue($value, $base->withCellAlignment(CellAlignment::RIGHT)->withFormat($measure['type'] === 'money' ? RetailExcelLayout::MONEY : ($measure['type'] === 'quantity' ? '#,##0.000' : '#,##0')), detectFormulas: false);
            }
            $writer->addRow(new Row($cells, height: $spec['source'] === 'detalle_ventas' ? 28 : 18));
        }
        if ($spec['totals']) {
            $base = $style->withFontBold(true)->withBackgroundColor('DAEBE6');
            $cells = [1 => Cell::fromValue('Total general', $base, detectFormulas: false)];
            foreach ($totals as $index => $amount) {
                $measure = $spec['values'][$index];
                $cells[count($spec['rows']) + $index + 1] = Cell::fromValue($measure['type'] === 'money' ? $amount / 100 : $amount, $base->withFormat($measure['type'] === 'money' ? RetailExcelLayout::MONEY : '#,##0')->withCellAlignment(CellAlignment::RIGHT), detectFormulas: false);
            }
            $writer->addRow(new Row($cells, height: 20));
        }
    }
}
