<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Commerce;
use App\Services\PaymentMethods;
use App\Services\ProductUnits;
use App\Services\Purchasing;
use App\Services\RetailExcel;
use App\Services\RetailSalesFacts;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class RetailOperationsTest extends TestCase
{
    private int $tenant;

    private int $depot;

    private int $store;

    private int $cash;

    private User $owner;

    private Commerce $commerce;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        $this->withoutVite();
        config(['business.retail_only' => true, 'business.demo_receipts' => true]);
        $this->tenant = DB::table('tenants')->insertGetId(['name' => 'Minimarket ficticio', 'slug' => 'retail-test']);
        DB::select("select set_config('app.tenant_id',?,true)", [(string) $this->tenant]);
        $this->owner = User::factory()->create();
        $this->owner->forceFill(['two_factor_secret' => encrypt('TEST'), 'two_factor_confirmed_at' => now()])->save();
        DB::table('memberships')->insert(['tenant_id' => $this->tenant, 'user_id' => $this->owner->id, 'role' => 'owner']);
        $this->actingAs($this->owner);
        $this->depot = DB::table('warehouses')->insertGetId(['tenant_id' => $this->tenant, 'name' => 'Depósito', 'branch' => 'Ficticio']);
        $this->store = DB::table('warehouses')->insertGetId(['tenant_id' => $this->tenant, 'name' => 'Tienda', 'branch' => 'Ficticio']);
        $this->cash = DB::table('cash_sessions')->insertGetId(['tenant_id' => $this->tenant, 'warehouse_id' => $this->store, 'user_id' => $this->owner->id, 'opening_minor' => 0]);
        $this->commerce = app(Commerce::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        DB::rollBack();
        parent::tearDown();
    }

    private function product(string $unit = 'kg', int $price = 980, string $name = 'Pollo fresco'): int
    {
        return DB::table('products')->insertGetId(['tenant_id' => $this->tenant, 'sku' => 'PR-'.Str::random(8), 'barcode' => '001234'.random_int(10000, 99999), 'name' => $name, 'price_minor' => $price, 'published' => true, 'measure_unit' => $unit, 'measure_scale' => ProductUnits::scale($unit)]);
    }

    private function receipt(int $product, int $quantity, int $warehouse, string $batch = '', ?string $expiry = null): array
    {
        return $this->commerce->run($this->tenant, (string) Str::uuid(), 'receipt', [], fn () => $this->commerce->receive($this->tenant, ['warehouse_id' => $warehouse, 'product_id' => $product, 'quantity' => $quantity, 'unit_cost_minor' => 700, 'supplier' => 'Proveedor ficticio', 'reference' => (string) Str::uuid(), 'batch_code' => $batch, 'expires_on' => $expiry]));
    }

    private function sale(int $product, int $quantity, int $cash, array $extra = []): array
    {
        $data = ['warehouse_id' => $this->store, 'cash_session_id' => $this->cash, 'customer_name' => 'Cliente ficticio', 'phone' => '-', 'delivery_method' => 'pickup', 'items' => [['product_id' => $product, 'quantity' => $quantity]], 'cash_minor' => $cash, 'cash_received_minor' => $cash, 'document_type' => 'boleta', ...$extra];

        return $this->commerce->run($this->tenant, (string) Str::uuid(), 'pos_sale', $data, fn () => $this->commerce->createOrder($this->tenant, $data, true));
    }

    public function test_retail_product_can_be_created_and_updated_with_an_empty_presentation(): void
    {
        $catalog = '/gestion/retail-test';
        $product = ['sku' => 'SIN-PRESENTACION', 'name' => 'Botella de prueba', 'price_minor' => 350, 'published' => true];

        $this->post("$catalog/productos", [...$product, 'measure_unit' => 'un', 'presentation' => ''])
            ->assertRedirect($catalog)
            ->assertSessionHasNoErrors();
        $id = DB::table('products')->where('sku', $product['sku'])->value('id');
        $this->assertNotNull($id);
        $this->assertDatabaseHas('products', ['id' => $id, 'presentation' => '', 'price_minor' => 350]);

        $update = "$catalog/productos/$id";
        $this->patch($update, [...$product, 'presentation' => 'Botella 500 ml'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['id' => $id, 'presentation' => 'Botella 500 ml']);

        $this->patch($update, [...$product, 'price_minor' => 375])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['id' => $id, 'presentation' => 'Botella 500 ml', 'price_minor' => 375]);

        $this->patch($update, [...$product, 'presentation' => null])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['id' => $id, 'presentation' => '', 'measure_unit' => 'un', 'measure_scale' => 1]);
    }

    public function test_weighted_receipt_transfer_sale_and_partial_return_preserve_exact_quantities_and_cents(): void
    {
        $product = $this->product();
        $this->receipt($product, 5500, $this->depot, 'POLLO-LOTE', today()->addDays(10)->toDateString());
        $transfer = $this->commerce->run($this->tenant, (string) Str::uuid(), 'transfer', [], fn () => $this->commerce->transfer($this->tenant, ['source_id' => $this->depot, 'destination_id' => $this->store, 'product_id' => $product, 'quantity' => 4000]));
        $this->commerce->run($this->tenant, (string) Str::uuid(), 'receive_transfer', [], fn () => $this->commerce->receiveTransfer($this->tenant, ['transfer_id' => $transfer['id'], 'quantity' => 4000]));
        $sale = $this->sale($product, 2350, 2303, ['cash_received_minor' => 2500]);
        $order = DB::table('orders')->where('id', $sale['id'])->first();
        $line = DB::table('order_lines')->where('order_id', $sale['id'])->first();
        $this->assertSame(2303, (int) $order->total_minor);
        $this->assertSame(197, (int) $order->change_minor);
        $this->assertSame(2350, (int) $line->quantity);
        $this->assertSame(1000, (int) $line->measure_scale);
        $this->assertSame(1500, (int) DB::table('stock_positions')->where('product_id', $product)->where('warehouse_id', $this->depot)->value('physical'));
        $this->assertSame(1650, (int) DB::table('stock_positions')->where('product_id', $product)->where('warehouse_id', $this->store)->value('physical'));
        $this->commerce->run($this->tenant, (string) Str::uuid(), 'return', [], fn () => $this->commerce->returnItems($this->tenant, ['line_id' => $line->id, 'quantity' => 350, 'condition' => 'available', 'reason' => 'Devolución ficticia parcial']));
        $this->assertSame(2000, (int) DB::table('stock_positions')->where('product_id', $product)->where('warehouse_id', $this->store)->value('physical'));
        $this->assertSame(343, (int) DB::table('orders')->where('id', $sale['id'])->value('returned_minor'));
        $this->assertSame(3500, (int) DB::table('stock_batches')->where('product_id', $product)->sum('quantity'));
    }

    public function test_fefo_and_expired_batches_are_enforced_without_changing_stock_on_rejection(): void
    {
        $product = $this->product('kg', 1000);
        $this->receipt($product, 2000, $this->store, 'LARGO', today()->addDays(20)->toDateString());
        $this->receipt($product, 1000, $this->store, 'CORTO', today()->addDay()->toDateString());
        $this->sale($product, 1250, 1250);
        $this->assertSame(0, (int) DB::table('stock_batches')->where('product_id', $product)->where('batch_code', 'CORTO')->value('quantity'));
        $this->assertSame(1750, (int) DB::table('stock_batches')->where('product_id', $product)->where('batch_code', 'LARGO')->value('quantity'));
        Carbon::setTestNow(now()->addDays(25));
        $orders = DB::table('orders')->count();
        try {
            $this->sale($product, 100, 100);
            $this->fail('Debe rechazar el lote vencido.');
        } catch (ValidationException $error) {
            $this->assertStringContainsString('stock apto', $error->getMessage());
        }
        $this->assertSame($orders, DB::table('orders')->count());
        $this->assertSame(1750, (int) DB::table('stock_positions')->where('product_id', $product)->value('physical'));
        $this->assertSame(1250, (int) DB::table('cash_entries')->sum('amount_minor'));
    }

    public function test_all_retail_payment_methods_keep_digital_money_out_of_the_cash_drawer(): void
    {
        $product = $this->product('un', 1000, 'Producto por unidad');
        $this->receipt($product, 20, $this->store);
        DB::table('memberships')->where('tenant_id', $this->tenant)->update(['role' => 'cashier']);
        foreach (PaymentMethods::digital() as $method) {
            $this->sale($product, 1, 0, ['payments' => [['method' => $method, 'amount_minor' => 1000, 'reference' => (string) Str::uuid()]], 'digital_verified' => true]);
        }
        $this->assertSame(6, DB::table('payments')->where('status', 'verified')->where('cash_session_id', $this->cash)->count());
        $this->assertSame(6000, (int) DB::table('payments')->sum('amount_minor'));
        $this->assertSame(0, DB::table('cash_entries')->count());
        $this->assertSame(14, (int) DB::table('stock_positions')->where('product_id', $product)->value('physical'));
    }

    public function test_unverified_or_disabled_digital_payment_rolls_back_the_whole_sale(): void
    {
        $product = $this->product('un', 1000);
        $this->receipt($product, 5, $this->store);
        foreach ([false, true] as $verified) {
            if ($verified) {
                DB::table('tenants')->where('id', $this->tenant)->update(['settings' => json_encode(['retail_payment_methods' => ['cash']])]);
            }
            try {
                $this->sale($product, 1, 0, ['payments' => [['method' => 'plin', 'amount_minor' => 1000, 'reference' => (string) Str::uuid()]], 'digital_verified' => $verified]);
                $this->fail('Debe rechazar el pago.');
            } catch (ValidationException) {
                $this->assertSame(5, (int) DB::table('stock_positions')->where('product_id', $product)->value('physical'));
            }
        }
        $this->assertSame(0, DB::table('orders')->count());
        $this->assertSame(0, DB::table('payments')->count());
    }

    public function test_retail_mode_blocks_public_store_and_validates_unit_changes(): void
    {
        $this->get('/tienda/retail-test')->assertNotFound();
        $this->postJson('/tienda/retail-test/pedido', [])->assertNotFound();
        $this->get('/gestion/retail-test/configurar')->assertNotFound();
        $this->get('/')->assertRedirect('/dashboard');
        $product = $this->product();
        $this->receipt($product, 1000, $this->store);
        $row = DB::table('products')->where('id', $product)->first();
        $this->patchJson('/gestion/retail-test/productos/'.$product, ['name' => $row->name, 'sku' => $row->sku, 'price_minor' => 980, 'published' => true, 'measure_unit' => 'un'])->assertUnprocessable()->assertJsonValidationErrors('measure_unit');
        $this->assertSame('kg', DB::table('products')->where('id', $product)->value('measure_unit'));
    }

    public function test_excel_has_real_sheets_preserves_leading_zero_barcodes_and_never_executes_formulas(): void
    {
        $product = $this->product('kg', 980, '=SUM(1,1)');
        DB::table('products')->where('id', $product)->update(['barcode' => '001234567890']);
        $this->receipt($product, 2350, $this->store, 'LOTE-EXCEL');
        $file = app(RetailExcel::class)->write($this->tenant, 'todo', null, null);
        $reader = new Reader;
        $reader->open($file);
        $sheets = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $rows = [];
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = array_slice($row->toArray(), 1);
            }
            $sheets[$sheet->getName()] = $rows;
        }
        $reader->close();
        $this->assertCount(23, $sheets);
        $products = array_values(array_filter($sheets['Productos'], fn ($row) => ($row[1] ?? '') === '001234567890'));
        $this->assertCount(1, $products);
        $this->assertSame('=SUM(1,1)', $products[0][2]);
        $inventory = array_values(array_filter($sheets['Inventario'], fn ($row) => ($row[0] ?? '') === '=SUM(1,1)'));
        $this->assertEquals(2.35, $inventory[0][4]);
        $receipts = array_values(array_filter($sheets['Recepciones'], fn ($row) => ($row[2] ?? '') === '=SUM(1,1)'));
        $this->assertEquals(16.45, $receipts[0][8]);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($file));
        $this->assertNotFalse($zip->getFromName('xl/tables/table19.xml'));
        $table = $zip->getFromName('xl/tables/table1.xml');
        $this->assertStringContainsString('name="SAS_productos"', $table);
        $this->assertStringContainsString('<autoFilter ref="B7:J8"', $table);
        $this->assertStringContainsString('totalsRowCount="1"', $table);
        $sheet = $zip->getFromName('xl/worksheets/sheet2.xml');
        $this->assertStringContainsString('ySplit="7"', $sheet);
        $this->assertStringContainsString('xSplit="2"', $sheet);
        $this->assertStringContainsString('rIdRetailTable', $sheet);
        $this->assertStringContainsString('SUBTOTAL(103,SAS_productos[SKU])', $sheet);
        $this->assertStringNotContainsString('SUBTOTAL(109,SAS_productos[Precio S/])', $sheet);
        $this->assertStringNotContainsString('<f>SUM(1,1)</f>', $sheet);
        foreach ([1, 2, 3] as $id) {
            $this->assertStringContainsString('<pivotTableDefinition', $zip->getFromName('xl/pivotTables/pivotTable'.$id.'.xml'));
        }
        $this->assertStringContainsString('recordCount="1"', $zip->getFromName('xl/pivotCache/pivotCacheDefinition1.xml'));
        $this->assertStringContainsString('relationships/vmlDrawing', $zip->getFromName('xl/worksheets/_rels/sheet21.xml.rels'));
        $this->assertStringContainsString('relationships/pivotTable', $zip->getFromName('xl/worksheets/_rels/sheet21.xml.rels'));
        $zip->close();
        unlink($file);
    }

    public function test_pivots_use_lima_days_sale_creator_exact_returns_and_the_filtered_source(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-23 03:00:00', 'UTC'));
        $product = $this->product();
        $this->receipt($product, 5000, $this->store);
        $sale = $this->sale($product, 2350, 1000, ['payments' => [['method' => 'yape', 'amount_minor' => 1303, 'reference' => 'PIVOT-TEST']], 'digital_verified' => true]);
        DB::table('orders')->where('id', $sale['id'])->update(['created_at' => '2026-12-23 03:00:00+00']);
        $line = DB::table('order_lines')->where('order_id', $sale['id'])->first();
        $this->commerce->run($this->tenant, (string) Str::uuid(), 'return', [], fn () => $this->commerce->returnItems($this->tenant, ['line_id' => $line->id, 'quantity' => 350, 'condition' => 'available', 'reason' => 'Prueba de análisis']));
        DB::table('order_events')->insert(['tenant_id' => $this->tenant, 'order_id' => $sale['id'], 'kind' => 'order_created', 'actor_id' => null, 'title' => 'Evento duplicado sintético', 'message' => 'Prueba de emisor único']);
        Carbon::setTestNow(Carbon::parse('2026-12-23 06:00:00', 'UTC'));
        $second = $this->sale($product, 1000, 980);
        DB::table('orders')->where('id', $second['id'])->update(['created_at' => '2026-12-23 06:00:00+00']);
        $missing = app(RetailSalesFacts::class)->dimensions((object) ['created_at' => '2026-12-23 03:00:00+00', 'analysis_cashier_id' => null, 'analysis_cashier_name' => null, 'analysis_warehouse' => 'Tienda']);
        $this->assertSame(['2026-12-22', 'Sin identificación histórica', 'Tienda'], $missing);
        foreach ([['2026-12-22', '2026-12-23', $this->store, 2], ['2026-12-22', '2026-12-22', $this->store, 1], ['2026-12-22', '2026-12-23', $this->depot, 0]] as [$from, $to, $warehouse, $expected]) {
            $file = app(RetailExcel::class)->write($this->tenant, 'analisis', null, null, $from, $to, $warehouse);
            try {
                $zip = new \ZipArchive;
                $this->assertTrue($zip->open($file));
                $cache = $zip->getFromName('xl/pivotCache/pivotCacheDefinition1.xml');
                $productPivot = $zip->getFromName('xl/pivotTables/pivotTable2.xml');
                $contentTypes = $zip->getFromName('[Content_Types].xml');
                $zip->close();
                $this->assertStringContainsString('recordCount="'.max(1, $expected).'"', $cache);
                $this->assertStringContainsString('worksheetSource name="SAS_ventas"', $cache);
                $this->assertStringContainsString('rowGrandTotals="0" colGrandTotals="0"', $productPivot);
                $this->assertStringNotContainsString('externalLink', $contentTypes);
                $reader = new Reader;
                $reader->open($file);
                $sheets = [];
                foreach ($reader->getSheetIterator() as $sheet) {
                    $sheets[$sheet->getName()] = [];
                    foreach ($sheet->getRowIterator() as $row) {
                        $sheets[$sheet->getName()][] = array_slice($row->toArray(), 1);
                    }
                }
                $reader->close();
                $this->assertCount(6, $sheets);
                $sales = array_values(array_filter($sheets['Ventas'], fn ($row) => ($row[0] ?? '') === $sale['id']));
                if ($expected === 0) {
                    $this->assertCount(0, $sales);

                    continue;
                }
                $this->assertCount(1, $sales);
                $this->assertSame('2026-12-22', $sales[0][11]->format('Y-m-d'));
                $this->assertStringContainsString('(#'.$this->owner->id.')', $sales[0][12]);
                $this->assertEquals(19.60, $sales[0][14]);
                $details = array_values(array_filter($sheets['Detalle_ventas'], fn ($row) => ($row[0] ?? '') === $sale['id']));
                $this->assertCount(1, $details);
                $this->assertEquals(3.43, $details[0][14]);
                $this->assertEquals(19.60, $details[0][15]);
                $this->assertEquals(2.0, $details[0][16]);
                if ($expected === 2) {
                    $historical = array_values(array_filter($sheets['Ventas'], fn ($row) => ($row[0] ?? '') === $second['id']));
                    $this->assertStringContainsString('(#'.$this->owner->id.')', $historical[0][12]);
                }
            } finally {
                unlink($file);
            }
        }
    }

    public function test_weighted_purchase_partial_receipt_and_reversal_keep_every_cent(): void
    {
        $first = $this->product('kg');
        $second = $this->product('l');
        $supplier = DB::table('suppliers')->insertGetId(['tenant_id' => $this->tenant, 'name' => 'Proveedor ficticio']);
        $purchasing = app(Purchasing::class);
        $doc = $this->commerce->run($this->tenant, (string) Str::uuid(), 'purchase_document', [], fn () => $purchasing->execute($this->tenant, 'purchase_document', ['supplier_id' => $supplier, 'warehouse_id' => $this->store, 'reference' => 'COMPRA-PESO', 'additional_minor' => 37, 'discount_minor' => 13, 'lines' => [['product_id' => $first, 'quantity' => 3500, 'unit_cost_minor' => 501], ['product_id' => $second, 'quantity' => 2000, 'unit_cost_minor' => 307]]]));
        $this->assertSame(2392, (int) $doc['total_minor']);
        $purchases = DB::table('purchases')->where('document_id', $doc['id'])->orderBy('id')->get();
        $this->assertCount(2, $purchases);
        $this->assertSame(2392, (int) $purchases->sum('total_cost_minor'));
        foreach ($purchases as $purchase) {
            $purchasing->execute($this->tenant, 'purchase_confirm', ['purchase_id' => $purchase->id]);
            $purchasing->execute($this->tenant, 'purchase_receive', ['purchase_id' => $purchase->id, 'quantity' => 1000]);
            $purchasing->execute($this->tenant, 'purchase_receive', ['purchase_id' => $purchase->id, 'quantity' => $purchase->quantity - 1000]);
        }
        $this->assertSame(2392, (int) DB::table('products')->sum('cost_value_minor'));
        $this->assertSame(2392, (int) DB::table('receipts')->sum('cost_value_minor'));
        $receipt = DB::table('purchase_receipts')->where('purchase_id', $purchases[0]->id)->orderBy('id')->first();
        $value = (int) DB::table('receipts')->where('id', $receipt->receipt_id)->value('cost_value_minor');
        $purchasing->execute($this->tenant, 'purchase_reverse', ['purchase_id' => $purchases[0]->id, 'receipt_id' => $receipt->id, 'reason' => 'Reverso ficticio de recepción']);
        $this->assertSame(2392 - $value, (int) DB::table('products')->sum('cost_value_minor'));
    }

    public function test_excel_permissions_and_period_validation_are_enforced_by_the_server(): void
    {
        $this->getJson('/gestion/retail-test/excel/ventas?from=2026-12-22&to=2026-12-01')->assertUnprocessable();
        DB::table('memberships')->where('tenant_id', $this->tenant)->update(['role' => 'cashier']);
        $this->get('/gestion/retail-test/excel/todo')->assertForbidden();
        $this->get('/gestion/retail-test/excel/analisis')->assertForbidden();
        $this->get('/gestion/retail-test/excel/inventario')->assertForbidden();
        DB::table('memberships')->where('tenant_id', $this->tenant)->update(['role' => 'warehouse']);
        $this->get('/gestion/retail-test/excel/ventas')->assertForbidden();
        $this->get('/gestion/retail-test/excel/analisis')->assertForbidden();
        $this->get('/gestion/retail-test/excel/pagos')->assertForbidden();
    }

    public function test_installed_central_health_and_physical_cash_registers_are_isolated(): void
    {
        $this->getJson('/escritorio/instalacion')->assertNotFound();
        config(['desktop.installed' => true, 'desktop.installation_demo' => true, 'desktop.instance' => 'test-central']);
        $this->getJson('/escritorio/instalacion')->assertOk()->assertJsonPath('instance', 'test-central')->assertJsonPath('terminals', 3)->assertJsonMissingPath('database');
        DB::table('cash_sessions')->where('id', $this->cash)->update(['closed_at' => now(), 'counted_minor' => 0]);
        $payload = ['action' => 'open_cash', 'warehouse_id' => $this->store, 'opening_minor' => 0, 'key' => (string) Str::uuid()];
        $this->postJson('/gestion/retail-test/operacion', $payload)->assertUnprocessable();
        $this->withHeader('X-SAS-Terminal', '1')->postJson('/gestion/retail-test/operacion', [...$payload, 'key' => (string) Str::uuid()])->assertRedirect();
        $cash = DB::table('cash_sessions')->whereNull('closed_at')->first();
        $this->assertSame(1, (int) $cash->terminal_number);
        $other = User::factory()->create(['two_factor_secret' => encrypt('TEST'), 'two_factor_confirmed_at' => now()]);
        DB::table('memberships')->insert(['tenant_id' => $this->tenant, 'user_id' => $other->id, 'role' => 'cashier']);
        $this->actingAs($other)->withHeader('X-SAS-Terminal', '1')->postJson('/gestion/retail-test/operacion', [...$payload, 'key' => (string) Str::uuid()])->assertUnprocessable();
        $this->withHeader('X-SAS-Terminal', '2')->postJson('/gestion/retail-test/operacion', [...$payload, 'key' => (string) Str::uuid()])->assertRedirect();
        $this->assertSame(2, DB::table('cash_sessions')->whereNull('closed_at')->count());
        $this->actingAs($this->owner);
        try {
            $this->commerce->cashSession($this->tenant, $cash->id);
            $this->fail('Un turno de Caja 1 no debe cobrar desde Caja 2.');
        } catch (ValidationException $error) {
            $this->assertStringContainsString('otra caja física', $error->getMessage());
        }
        $this->withHeader('X-SAS-Terminal', '1');
        request()->headers->set('X-SAS-Terminal', '1');
        $this->assertSame($cash->id, $this->commerce->cashSession($this->tenant, $cash->id)->id);
    }

    public function test_transferred_lots_keep_expiry_and_expired_availability_is_zero(): void
    {
        $product = $this->product('kg', 1000);
        $expiry = today()->addDay()->toDateString();
        $this->receipt($product, 2000, $this->depot, 'TRAZABLE', $expiry);
        $transfer = $this->commerce->transfer($this->tenant, ['source_id' => $this->depot, 'destination_id' => $this->store, 'product_id' => $product, 'quantity' => 1500]);
        $this->commerce->receiveTransfer($this->tenant, ['transfer_id' => $transfer['id'], 'quantity' => 500]);
        $this->commerce->receiveTransfer($this->tenant, ['transfer_id' => $transfer['id'], 'quantity' => 1000]);
        $this->assertSame(1500, (int) DB::table('stock_batches')->where('product_id', $product)->where('warehouse_id', $this->store)->where('batch_code', 'TRAZABLE')->where('expires_on', $expiry)->sum('quantity'));
        Carbon::setTestNow(now()->addDays(3));
        $this->get('/gestion/retail-test/operacion/inventario?stock=restock')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->has('data.stock', 2)->where('data.stock.0.available', fn ($value) => (int) $value === 0));
    }

    public function test_expiry_uses_lima_midnight_instead_of_utc_midnight(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-23 03:00:00', 'UTC'));
        $product = $this->product('kg', 1000);
        $this->receipt($product, 1000, $this->store, 'VENCE-HOY', '2026-12-22');
        $this->sale($product, 500, 500);
        Carbon::setTestNow(Carbon::parse('2026-12-23 05:00:00', 'UTC'));
        try {
            $this->sale($product, 500, 500);
            $this->fail('Ya venció a medianoche de Lima.');
        } catch (ValidationException $error) {
            $this->assertStringContainsString('stock apto', $error->getMessage());
        }
        $this->assertSame(500, (int) DB::table('stock_positions')->where('product_id', $product)->value('physical'));
    }

    public function test_new_batch_tables_enforce_tenant_isolation_and_immutable_history(): void
    {
        $product = $this->product();
        $this->receipt($product, 1000, $this->store, 'AISLADO');
        $this->assertSame(1, DB::table('stock_batches')->count());
        $this->assertSame(1, DB::table('stock_batch_movements')->count());
        foreach (['stock_batches', 'stock_batch_movements'] as $table) {
            $security = DB::selectOne('SELECT relrowsecurity,relforcerowsecurity FROM pg_class WHERE oid=?::regclass', [$table]);
            $this->assertTrue($security->relrowsecurity);
            $this->assertTrue($security->relforcerowsecurity);
        }
        $other = DB::table('tenants')->insertGetId(['name' => 'Otra empresa ficticia', 'slug' => 'retail-isolation']);
        DB::select("select set_config('app.tenant_id',?,true)", [(string) $other]);
        $this->assertSame(0, DB::table('stock_batches')->count());
        $this->assertSame(0, DB::table('stock_batch_movements')->count());
        DB::select("select set_config('app.tenant_id',?,true)", [(string) $this->tenant]);
        try {
            DB::transaction(fn () => DB::table('stock_batch_movements')->update(['kind' => 'alterado']));
            $this->fail('El historial de lotes debe ser inmutable.');
        } catch (QueryException) {
            $this->assertSame('receipt', DB::table('stock_batch_movements')->value('kind'));
        }
    }

    public function test_excel_download_is_not_throttled_by_previous_business_operations(): void
    {
        $product = $this->product('un');
        for ($index = 0; $index < 12; $index++) {
            $this->postJson('/gestion/retail-test/operacion', ['action' => 'receipt', 'key' => (string) Str::uuid(), 'warehouse_id' => $this->store, 'product_id' => $product, 'quantity' => 1, 'unit_cost_minor' => 700, 'supplier' => 'Proveedor ficticio', 'reference' => 'RECEPCION-'.$index])->assertRedirect();
        }
        $response = $this->get('/gestion/retail-test/excel/productos')->assertOk()->assertDownload();
        $file = $response->baseResponse->getFile()->getPathname();
        $this->assertStringContainsString('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $response->headers->get('Content-Type'));
        $this->assertSame('PK', file_get_contents($file, length: 2));
        unlink($file);
    }

    public function test_selected_warehouse_filters_inventory_and_both_transfer_endpoints(): void
    {
        $product = $this->product();
        $sku = DB::table('products')->where('id', $product)->value('sku');
        $this->receipt($product, 4000, $this->depot);
        $this->receipt($product, 2000, $this->store);
        $this->commerce->transfer($this->tenant, ['source_id' => $this->depot, 'destination_id' => $this->store, 'product_id' => $product, 'quantity' => 1000]);
        $file = app(RetailExcel::class)->write($this->tenant, 'todo', null, null, location: $this->store);
        $reader = new Reader;
        $reader->open($file);
        $found = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $values = array_slice($row->toArray(), 1);
                if ($sheet->getName() === 'Inventario' && ($values[1] ?? '') === $sku) {
                    $found['inventory'][] = $values;
                }
                if ($sheet->getName() === 'Traslados' && ($values[3] ?? '') === $sku) {
                    $found['transfers'][] = $values;
                }
            }
        }
        $reader->close();
        unlink($file);
        $this->assertCount(1, $found['inventory']);
        $this->assertSame('Tienda', $found['inventory'][0][2]);
        $this->assertEquals(2, $found['inventory'][0][4]);
        $this->assertCount(1, $found['transfers']);
        $this->assertSame('Depósito', $found['transfers'][0][5]);
        $this->assertSame('Tienda', $found['transfers'][0][6]);
        DB::table('memberships')->where('tenant_id', $this->tenant)->update(['role' => 'warehouse', 'warehouse_ids' => json_encode([$this->depot])]);
        $this->get('/gestion/retail-test/excel/inventario?warehouse='.$this->store)->assertForbidden();
        $this->getJson('/gestion/retail-test/excel/inventario?warehouse=-1')->assertUnprocessable();
    }

    public function test_scan_lookup_and_checkout_use_registered_price_and_ignore_client_price(): void
    {
        $product = $this->product('un', 350, 'Producto escaneable');
        $barcode = '00012345678905';
        DB::table('products')->where('id', $product)->update(['barcode' => $barcode]);
        $this->receipt($product, 5, $this->store);
        $this->getJson('/gestion/retail-test/buscar-productos?code='.$barcode)->assertOk()->assertJsonPath('0.barcode', $barcode)->assertJsonPath('0.price_minor', 350);
        $data = ['action' => 'pos_sale', 'key' => (string) Str::uuid(), 'warehouse_id' => $this->store, 'cash_session_id' => $this->cash, 'customer_name' => 'Cliente ficticio', 'phone' => '-', 'delivery_method' => 'pickup', 'document_type' => 'ticket', 'items' => [['product_id' => $product, 'quantity' => 2, 'price_minor' => 1, 'unit_minor' => 1]], 'cash_minor' => 2, 'cash_received_minor' => 2, 'payments' => []];
        $this->postJson('/gestion/retail-test/operacion', $data)->assertUnprocessable();
        $this->assertSame(0, DB::table('orders')->count());
        $this->assertSame(5, (int) DB::table('stock_positions')->where('product_id', $product)->value('physical'));
        $this->postJson('/gestion/retail-test/operacion', [...$data, 'key' => (string) Str::uuid(), 'cash_minor' => 700, 'cash_received_minor' => 1000])->assertRedirect();
        $this->assertSame(700, (int) DB::table('orders')->value('total_minor'));
        $this->assertSame(350, (int) DB::table('order_lines')->value('unit_minor'));
        $this->assertSame(3, (int) DB::table('stock_positions')->where('product_id', $product)->value('physical'));
    }
}
