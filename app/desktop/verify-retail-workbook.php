<?php

use OpenSpout\Reader\XLSX\Reader;

// Acceptance reader: no Laravel boot, database connection or mutations.
if (PHP_SAPI !== 'cli' || $argc !== 3) {
    exit(1);
}
require __DIR__.'/../vendor/autoload.php';
$result = json_decode(file_get_contents($argv[2]), true, flags: JSON_THROW_ON_ERROR);
$reader = new Reader;
$reader->open($argv[1]);
$sheets = [];
foreach ($reader->getSheetIterator() as $sheet) {
    $sheets[$sheet->getName()] = [];
    foreach ($sheet->getRowIterator() as $row) {
        $sheets[$sheet->getName()][] = array_slice($row->toArray(), 1);
    }
}
$reader->close();
$check = function (bool $condition, string $message): void {
    if (! $condition) {
        throw new RuntimeException($message);
    }
};
$check(count($sheets) === 23, 'El libro debe tener veintitrés hojas.');
[$chicken, $unit] = $result['products'];
$order = basename($result['orderUrl']);
foreach ([$chicken, $unit] as $product) {
    $found = array_values(array_filter($sheets['Productos'], fn ($row) => ($row[0] ?? '') === $product['sku']));
    $check(count($found) === 1 && $found[0][1] === $product['barcode'], 'Código con ceros iniciales conservado como texto.');
    $check($found[0][5] === $product['unit'], 'Unidad de producto correcta.');
}
$sales = array_values(array_filter($sheets['Ventas'], fn ($row) => ($row[0] ?? '') === $order));
$check(count($sales) === 1 && round($sales[0][8] * 100) === 3003.0, 'La venta Excel debe ser S/30.03.');
$details = array_values(array_filter($sheets['Detalle_ventas'], fn ($row) => ($row[0] ?? '') === $order));
$check(count($details) === 2, 'Dos líneas en el detalle Excel.');
$weight = array_values(array_filter($details, fn ($row) => $row[3] === $chicken['sku']))[0];
$check((float) $weight[6] === 2.35 && (float) $weight[10] === 23.03, 'Peso 2.350kg e importe S/23.03.');
$payments = array_values(array_filter($sheets['Pagos'], fn ($row) => ($row[2] ?? '') === $order));
$check(count($payments) === 3 && round(array_sum(array_column($payments, 5)) * 100) === 3003.0, 'Tres pagos suman S/30.03.');
$inventory = array_values(array_filter($sheets['Inventario'], fn ($row) => ($row[1] ?? '') === $chicken['sku']));
$check(count($inventory) === 2 && round(array_sum(array_column($inventory, 4)) * 1000) === 3150.0, 'Saldo total 3.150kg, entre depósito y tienda.');
echo json_encode(['result' => 'passed', 'sheets' => array_map('count', $sheets), 'leading_zero_codes' => true, 'weighted_sale_minor' => 3003, 'payments' => 3, 'chicken_stock_kg' => 3.15], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
