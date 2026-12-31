<?php

namespace App\Services;

use DOMDocument;
use RuntimeException;
use ZipArchive;

/** Native OOXML PivotTable parts. No Office installation or external data connection is required to export.
 * @phpstan-import-type PivotReport from RetailPivotReports
 */
class RetailPivotPackage
{
    private const REL = 'http://schemas.openxmlformats.org/package/2006/relationships';

    private const OFFICE_REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/';

    /** @param list<PivotReport> $reports */
    public function write(string $file, array $reports): void
    {
        $zip = new ZipArchive;
        if ($zip->open($file) !== true) {
            throw new RuntimeException('No se pudo completar el libro dinámico.');
        }
        $closed = false;
        try {
            $types = $this->document($this->entry($zip, '[Content_Types].xml'));
            $styles = $this->document($this->entry($zip, 'xl/styles.xml'));
            $money = $this->format($styles, RetailExcelLayout::MONEY);
            $quantity = $this->format($styles, '#,##0.000');
            $date = $this->format($styles, 'dd/mm/yyyy');
            $this->put($zip, 'xl/styles.xml', $styles->saveXML());
            $book = $this->document($this->entry($zip, 'xl/workbook.xml'));
            $bookRels = $this->document($this->entry($zip, 'xl/_rels/workbook.xml.rels'));
            $cacheNodes = $book->createElementNS(RetailPivotCache::NS, 'pivotCaches');
            $book->documentElement->appendChild($cacheNodes);
            $caches = [];
            foreach ($reports as $index => $report) {
                $cache = $report['cache'];
                if (! isset($caches[$cache->name])) {
                    $cacheId = count($caches) + 1;
                    $caches[$cache->name] = $cacheId;
                    $cacheNode = $book->createElementNS(RetailPivotCache::NS, 'pivotCache');
                    $cacheNode->setAttribute('cacheId', (string) $cacheId);
                    $cacheNode->setAttributeNS(rtrim(self::OFFICE_REL, '/'), 'r:id', 'rIdPivotCache'.$cacheId);
                    $cacheNodes->appendChild($cacheNode);
                    $this->relationship($bookRels, 'rIdPivotCache'.$cacheId, 'pivotCacheDefinition', 'pivotCache/pivotCacheDefinition'.$cacheId.'.xml');
                    $this->put($zip, 'xl/pivotCache/pivotCacheDefinition'.$cacheId.'.xml', $cache->definition($money, $date));
                    if (! $zip->addFile($cache->records(), 'xl/pivotCache/pivotCacheRecords'.$cacheId.'.xml')) {
                        throw new RuntimeException('No se pudo escribir la caché dinámica.');
                    }
                    $cacheRels = $this->relationships();
                    $this->relationship($cacheRels, 'rIdRecords', 'pivotCacheRecords', 'pivotCacheRecords'.$cacheId.'.xml');
                    $this->put($zip, 'xl/pivotCache/_rels/pivotCacheDefinition'.$cacheId.'.xml.rels', $cacheRels->saveXML());
                    $this->contentType($types, '/xl/pivotCache/pivotCacheDefinition'.$cacheId.'.xml', 'pivotCacheDefinition');
                    $this->contentType($types, '/xl/pivotCache/pivotCacheRecords'.$cacheId.'.xml', 'pivotCacheRecords');
                }
                $id = $index + 1;
                $this->put($zip, 'xl/pivotTables/pivotTable'.$id.'.xml', $this->definition($report, $caches[$cache->name], $money, $quantity, $date));
                $pivotRels = $this->relationships();
                $this->relationship($pivotRels, 'rIdCache', 'pivotCacheDefinition', '../pivotCache/pivotCacheDefinition'.$caches[$cache->name].'.xml');
                $this->put($zip, 'xl/pivotTables/_rels/pivotTable'.$id.'.xml.rels', $pivotRels->saveXML());
                $sheetRelationship = 'xl/worksheets/_rels/sheet'.$report['sheet'].'.xml.rels';
                $existing = $zip->getFromName($sheetRelationship);
                $sheetRels = $existing === false ? $this->relationships() : $this->document($existing);
                $this->relationship($sheetRels, 'rIdPivot', 'pivotTable', '../pivotTables/pivotTable'.$id.'.xml');
                $this->put($zip, $sheetRelationship, $sheetRels->saveXML());
                $this->contentType($types, '/xl/pivotTables/pivotTable'.$id.'.xml', 'pivotTable');
            }
            $this->put($zip, '[Content_Types].xml', $types->saveXML());
            $this->put($zip, 'xl/workbook.xml', $book->saveXML());
            $this->put($zip, 'xl/_rels/workbook.xml.rels', $bookRels->saveXML());
            if (! $zip->close()) {
                throw new RuntimeException('No se pudo finalizar el libro dinámico.');
            }
            $closed = true;
        } finally {
            if (! $closed) {
                $zip->close();
            }
        }
    }

    /** @param PivotReport $report */
    private function definition(array $report, int $cacheId, int $money, int $quantity, int $date): string
    {
        $spec = $report['spec'];
        $cache = $report['cache'];
        $columns = count($spec['rows']) + count($spec['values']);
        $last = chr(65 + $columns);
        $end = 14 + max(1, count($report['rows'])) + ($spec['totals'] ? 1 : 0);
        $xml = '<?xml version="1.0" encoding="UTF-8"?><pivotTableDefinition xmlns="'.RetailPivotCache::NS.'" name="'.$spec['name'].'" cacheId="'.$cacheId.'" dataCaption="Importes" grandTotalCaption="Total general" updatedVersion="3" minRefreshableVersion="3" createdVersion="3" useAutoFormatting="1" preserveFormatting="1" compact="0" compactData="0" indent="0" rowGrandTotals="'.($spec['totals'] ? '1' : '0').'" colGrandTotals="'.($spec['totals'] ? '1' : '0').'"><location ref="B13:'.$last.$end.'" firstHeaderRow="1" firstDataRow="2" firstDataCol="'.count($spec['rows']).'" rowPageCount="'.count($spec['pages']).'" colPageCount="1"/><pivotFields count="'.count($cache->headers).'">';
        foreach ($cache->headers as $field => $header) {
            $axis = in_array($header, $spec['rows'], true) ? 'axisRow' : (in_array($header, $spec['pages'], true) ? 'axisPage' : null);
            $data = in_array($header, array_column($spec['values'], 'field'), true);
            $xml .= '<pivotField compact="0" outline="0" showAll="0" defaultSubtotal="0"';
            if ($axis !== null) {
                $xml .= ' axis="'.$axis.'"';
            }
            if ($axis === 'axisRow') {
                $xml .= ' sortType="ascending"';
            }
            if ($data) {
                $xml .= ' dataField="1"';
            }
            if ($header === 'Día') {
                $xml .= ' numFmtId="'.$date.'"';
            }
            if ($axis !== null) {
                $items = $cache->items($field);
                $xml .= '><items count="'.max(1, count($items)).'">';
                foreach ($items as $item => $value) {
                    $xml .= '<item x="'.$item.'"/>';
                }
                if ($items === []) {
                    $xml .= '<item t="default"/>';
                }
                $xml .= '</items></pivotField>';
            } else {
                $xml .= '/>';
            }
        }
        $xml .= '</pivotFields><rowFields count="'.count($spec['rows']).'">';
        foreach ($spec['rows'] as $field) {
            $xml .= '<field x="'.$cache->field($field).'"/>';
        }
        $xml .= '</rowFields><rowItems count="'.(max(1, count($report['rows'])) + ($spec['totals'] ? 1 : 0)).'">';
        foreach ($report['rows'] as $row) {
            $xml .= '<i>';
            foreach ($spec['rows'] as $index => $field) {
                $item = array_search($row['keys'][$index], $cache->items($cache->field($field)), true);
                if ($item === false) {
                    throw new RuntimeException('Falta una categoría del análisis.');
                }
                $xml .= '<x v="'.$item.'"/>';
            }
            $xml .= '</i>';
        }
        if ($report['rows'] === []) {
            $xml .= '<i><x/></i>';
        }
        if ($spec['totals']) {
            $xml .= '<i t="grand"><x/></i>';
        }
        $xml .= '</rowItems><colFields count="1"><field x="-2"/></colFields><colItems count="'.count($spec['values']).'">';
        foreach ($spec['values'] as $index => $value) {
            $xml .= '<i i="'.$index.'"><x v="'.$index.'"/></i>';
        }
        $xml .= '</colItems><pageFields count="'.count($spec['pages']).'">';
        foreach ($spec['pages'] as $field) {
            $xml .= '<pageField fld="'.$cache->field($field).'" hier="-1"/>';
        }
        $xml .= '</pageFields><dataFields count="'.count($spec['values']).'">';
        foreach ($spec['values'] as $value) {
            $format = $value['type'] === 'money' ? $money : ($value['type'] === 'quantity' ? $quantity : 0);
            $xml .= '<dataField name="'.RetailPivotCache::escape($value['caption']).'" fld="'.$cache->field($value['field']).'" subtotal="'.($value['type'] === 'count' ? 'count' : 'sum').'" numFmtId="'.$format.'"/>';
        }

        return $xml.'</dataFields><pivotTableStyleInfo name="PivotStyleMedium9" showRowHeaders="1" showColHeaders="1" showRowStripes="1" showColStripes="0" showLastColumn="1"/><extLst><ext uri="{962EF5D1-5CA2-4c93-8EF4-DBF5C05439D2}" xmlns:x14="http://schemas.microsoft.com/office/spreadsheetml/2009/9/main"><x14:pivotTableDefinition hideValuesRow="1" xmlns:xm="http://schemas.microsoft.com/office/excel/2006/main"/></ext></extLst></pivotTableDefinition>';
    }

    private function format(DOMDocument $doc, string $code): int
    {
        $max = 163;
        foreach ($doc->getElementsByTagNameNS(RetailPivotCache::NS, 'numFmt') as $format) {
            if ($format->getAttribute('formatCode') === $code) {
                return (int) $format->getAttribute('numFmtId');
            }
            $max = max($max, (int) $format->getAttribute('numFmtId'));
        }
        $formats = $doc->getElementsByTagNameNS(RetailPivotCache::NS, 'numFmts')->item(0);
        if ($formats === null) {
            $formats = $doc->createElementNS(RetailPivotCache::NS, 'numFmts');
            $doc->documentElement->insertBefore($formats, $doc->documentElement->firstChild);
        }
        $format = $doc->createElementNS(RetailPivotCache::NS, 'numFmt');
        $format->setAttribute('numFmtId', (string) ($max + 1));
        $format->setAttribute('formatCode', $code);
        $formats->appendChild($format);
        $formats->setAttribute('count', (string) $formats->childNodes->length);

        return $max + 1;
    }

    private function relationship(DOMDocument $doc, string $id, string $type, string $target): void
    {
        $node = $doc->createElementNS(self::REL, 'Relationship');
        $node->setAttribute('Id', $id);
        $node->setAttribute('Type', self::OFFICE_REL.$type);
        $node->setAttribute('Target', $target);
        $doc->documentElement->appendChild($node);
    }

    private function contentType(DOMDocument $doc, string $path, string $type): void
    {
        $node = $doc->createElementNS('http://schemas.openxmlformats.org/package/2006/content-types', 'Override');
        $node->setAttribute('PartName', $path);
        $node->setAttribute('ContentType', 'application/vnd.openxmlformats-officedocument.spreadsheetml.'.$type.'+xml');
        $doc->documentElement->appendChild($node);
    }

    private function relationships(): DOMDocument
    {
        return $this->document('<?xml version="1.0"?><Relationships xmlns="'.self::REL.'"/>');
    }

    private function document(string $xml): DOMDocument
    {
        $doc = new DOMDocument;
        if (! $doc->loadXML($xml, LIBXML_NONET)) {
            throw new RuntimeException('La estructura dinámica de Excel no es válida.');
        }

        return $doc;
    }

    private function entry(ZipArchive $zip, string $name): string
    {
        $value = $zip->getFromName($name);
        if ($value === false) {
            throw new RuntimeException('Falta una parte del libro dinámico.');
        }

        return $value;
    }

    private function put(ZipArchive $zip, string $name, string|false $value): void
    {
        if ($value === false || ! $zip->addFromString($name, $value)) {
            throw new RuntimeException('No se pudo escribir el libro dinámico.');
        }
    }
}
