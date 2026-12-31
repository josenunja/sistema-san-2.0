<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Options\PageMargin;
use OpenSpout\Writer\XLSX\Options\PageOrientation;
use OpenSpout\Writer\XLSX\Options\PageSetup;
use OpenSpout\Writer\XLSX\Options\PaperSize;
use OpenSpout\Writer\XLSX\Writer;

class RetailExcel
{
    public const SCOPES = ['productos', 'almacenes', 'inventario', 'valorizacion', 'proveedores', 'clientes', 'compras', 'recepciones', 'traslados', 'lotes', 'kardex', 'ventas', 'detalle_ventas', 'pagos', 'creditos', 'devoluciones', 'reembolsos', 'caja', 'movimientos_caja'];

    /** @param list<int>|null $warehouses */
    public function write(int $tenant, string $scope, ?array $warehouses, ?int $cashier, ?string $from = null, ?string $to = null, ?int $location = null): string
    {
        $folder = storage_path('app/retail-exports');
        if (! is_dir($folder)) {
            mkdir($folder, 0700, true);
        }
        $file = tempnam($folder, 'xlsx-');
        if ($file === false) {
            throw new \RuntimeException('No se pudo preparar el Excel.');
        }
        $writer = new Writer(new Options(FALLBACK_STYLE: new Style(fontSize: 10, fontName: 'Helvetica Neue'), DEFAULT_ROW_HEIGHT: 14, pageMargin: new PageMargin(top: 0.25, right: 0.25, bottom: 0.25, left: 0.25), pageSetup: new PageSetup(PageOrientation::LANDSCAPE, PaperSize::A4, fitToHeight: 0, fitToWidth: 1)));
        $writer->openToFile($file);
        $settings = json_decode(DB::table('tenants')->where('id', $tenant)->value('settings'), true) ?: [];
        $company = $settings['legal_name'] ?? (string) DB::table('tenants')->where('id', $tenant)->value('name');
        $locationName = $location !== null ? (string) DB::table('warehouses')->where('tenant_id', $tenant)->where('id', $location)->value('name') : ($warehouses === null ? 'Todos' : DB::table('warehouses')->where('tenant_id', $tenant)->whereIn('id', $warehouses)->pluck('name')->implode(', '));
        $context = 'Almacén: '.($locationName ?: 'Sin almacenes autorizados').'. Período: '.($from ?? 'Inicio').' a '.($to ?? 'Actual').'.';
        $layout = new RetailExcelLayout($writer, $company, $context);
        $pivots = in_array($scope, ['todo', 'analisis'], true) ? new RetailPivotReports($folder) : null;
        $closed = false;
        $groups = $scope === 'todo' ? ['resumen', ...self::SCOPES] : ($scope === 'analisis' ? ['resumen', 'ventas', 'detalle_ventas'] : ($scope === 'caja' ? ['caja', 'movimientos_caja', 'pagos'] : ($scope === 'ventas' ? ['ventas', 'detalle_ventas', 'pagos'] : [$scope])));
        try {
            foreach ($groups as $index => $group) {
                $sheet = $index === 0 ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
                $sheet->setName(ucfirst($group));
                if ($group === 'resumen') {
                    $layout->begin($sheet, $group, ['Indicador', 'Valor']);
                    foreach ($this->summary($tenant, $from, $to, $location !== null ? [$location] : $warehouses) as $values) {
                        $layout->record($group, ['Indicador', 'Valor'], $values);
                    }

                    continue;
                }
                [$headers, $query, $mapper] = $this->definition($tenant, $group, $warehouses, $cashier);
                if ($location !== null) {
                    if ($group === 'traslados') {
                        $query->where(fn ($q) => $q->where('transfers.source_id', $location)->orWhere('transfers.destination_id', $location));
                    } else {
                        $warehouseColumn = match ($group) {
                            'almacenes' => 'warehouses.id', 'inventario' => 'stock_positions.warehouse_id', 'compras' => 'purchases.warehouse_id',
                            'recepciones' => 'receipts.warehouse_id', 'lotes' => 'stock_batches.warehouse_id', 'kardex' => 'stock_movements.warehouse_id',
                            'ventas', 'detalle_ventas', 'pagos', 'creditos', 'devoluciones', 'reembolsos' => 'orders.warehouse_id',
                            'caja', 'movimientos_caja' => 'cash_sessions.warehouse_id', default => null,
                        };
                        if ($warehouseColumn !== null) {
                            $query->where($warehouseColumn, $location);
                        }
                    }
                }
                if (! in_array($group, ['productos', 'almacenes', 'inventario', 'valorizacion', 'proveedores', 'clientes', 'creditos', 'lotes'], true)) {
                    $column = match ($group) {
                        'caja' => 'cash_sessions.opened_at', 'detalle_ventas', 'ventas' => 'orders.created_at', 'pagos' => 'payments.created_at', 'compras' => 'purchases.created_at', 'recepciones' => 'receipts.created_at', 'traslados' => 'transfers.created_at', 'kardex' => 'stock_movements.created_at', 'devoluciones' => 'returns.created_at', 'reembolsos' => 'refunds.created_at', 'movimientos_caja' => 'cash_entries.created_at', default => abort(404)
                    };
                    if ($from) {
                        $query->where($column, '>=', Carbon::parse($from, 'America/Lima')->utc());
                    }
                    if ($to) {
                        $query->where($column, '<', Carbon::parse($to, 'America/Lima')->addDay()->utc());
                    }
                }
                $layout->begin($sheet, $group, $headers);
                $pivots?->start($group, $headers);
                $count = 0;
                // All SQL is executed while ResolveTenant's transaction and SET LOCAL are active.
                foreach ($query->cursor() as $row) {
                    if (++$count > 100000) {
                        app(Commerce::class)->fail('El reporte supera 100.000 filas por hoja. Reduce el período o solicita un reporte por sección.');
                    }
                    $values = $layout->record($group, $headers, $mapper($row));
                    $pivots?->capture($group, $headers, $values);
                }
                $layout->finish($group);
            }
            $pivots?->render($writer, $company, $context);
            $writer->close();
            $closed = true;
            app(RetailExcelTables::class)->apply($file, $layout->tables());
            $pivots?->apply($file);
        } catch (\Throwable $error) {
            if (! $closed) {
                $writer->close();
            }
            if (is_file($file)) {
                unlink($file);
            }
            throw $error;
        }

        return $file;
    }

    /** @param list<int>|null $warehouses
     * @return list<array{string,int|float|string|FormulaCell}>
     */
    private function summary(int $tenant, ?string $from, ?string $to, ?array $warehouses): array
    {
        $clip = function (Builder $query, string $column) use ($from, $to): Builder {
            if ($from) {
                $query->where($column, '>=', Carbon::parse($from, 'America/Lima')->utc());
            }
            if ($to) {
                $query->where($column, '<', Carbon::parse($to, 'America/Lima')->addDay()->utc());
            }

            return $query;
        };
        $orders = $clip(DB::table('orders')->where('tenant_id', $tenant)->where('channel', 'pos')->where('status', 'confirmed')->when($warehouses !== null, fn ($q) => $q->whereIn('warehouse_id', $warehouses)), 'created_at');
        $payments = $clip(DB::table('payments')->where('tenant_id', $tenant)->where('status', 'verified')->whereIn('order_id', DB::table('orders')->where('tenant_id', $tenant)->where('channel', 'pos')->when($warehouses !== null, fn ($q) => $q->whereIn('warehouse_id', $warehouses))->select('id')), 'created_at');
        $settings = json_decode(DB::table('tenants')->where('id', $tenant)->value('settings'), true) ?: [];

        return [
            ['Empresa', $settings['legal_name'] ?? (string) DB::table('tenants')->where('id', $tenant)->value('name')],
            ['Generado (Lima)', now('America/Lima')->format('d/m/Y H:i:s')],
            ['Desde', $from ?? 'Todo el historial'], ['Hasta', $to ?? 'Actual'],
            ['Productos activos', DB::table('products')->where('tenant_id', $tenant)->where('archived', false)->count()],
            ['Almacenes', DB::table('warehouses')->where('tenant_id', $tenant)->count()],
            ['Ventas confirmadas en el período', (clone $orders)->count()],
            ['Ventas brutas S/', (int) (clone $orders)->sum('total_minor') / 100],
            ['Devoluciones asociadas a esas ventas S/', (int) (clone $orders)->sum('returned_minor') / 100],
            ['Cobros verificados en el período S/', (int) $payments->sum('amount_minor') / 100],
            ['Lotes vencidos con saldo', DB::table('stock_batches')->where('tenant_id', $tenant)->where('quantity', '>', 0)->where('expires_on', '<', now('America/Lima')->toDateString())->count()],
            ['Validez del comprobante', config('business.demo_receipts') ? 'DEMOSTRACIÓN - SIN VALIDEZ FISCAL' : 'Consultar estado fiscal de cada documento'],
            ['Criterio de saldos', 'Inventario, créditos y valorización muestran saldo actual; las fechas filtran movimientos.'],
            ['Ventas visibles en Excel', new FormulaCell('=SUBTOTAL(103,SAS_ventas[Venta])', (clone $orders)->count())],
            ['Importe de ventas visibles S/', new FormulaCell('=SUBTOTAL(109,SAS_ventas[Total S/])', (int) (clone $orders)->sum('total_minor') / 100)],
        ];
    }

    /** @param list<int>|null $warehouses
     * @return array{list<string>,Builder,callable(\stdClass):list<mixed>}
     */
    private function definition(int $tenant, string $scope, ?array $warehouses, ?int $cashier): array
    {
        $unit = fn (\stdClass $row, string $field) => (int) $row->{$field} / (int) ($row->measure_scale ?? 1);
        $money = fn (mixed $value) => (int) $value / 100;
        $date = fn (string $value) => $value === '' ? '' : Carbon::parse($value)->timezone('America/Lima')->format('d/m/Y H:i:s');
        if ($scope === 'almacenes') {
            return [['Almacén', 'Nombre', 'Sucursal'], DB::table('warehouses')->where('tenant_id', $tenant)->when($warehouses !== null, fn ($q) => $q->whereIn('id', $warehouses))->orderBy('id'), fn (\stdClass $r) => [$r->id, $r->name, $r->branch]];
        }
        if ($scope === 'proveedores') {
            return [['Proveedor', 'Nombre', 'Documento / referencia', 'Contacto'], DB::table('suppliers')->where('tenant_id', $tenant)->orderBy('name'), fn (\stdClass $r) => [$r->id, $r->name, $r->reference, $r->contact]];
        }
        if ($scope === 'clientes') {
            return [['Cliente', 'Nombre', 'Teléfono', 'Correo', 'Dirección', 'Límite de crédito S/', 'Plazo días'], DB::table('customers')->where('tenant_id', $tenant)->orderBy('name'), fn (\stdClass $r) => [$r->id, $r->name, $r->phone, $r->email, $r->address, $money($r->credit_limit_minor), $r->credit_days]];
        }
        if ($scope === 'valorizacion') {
            return [['SKU', 'Producto', 'Unidad', 'Cantidad con costo (incluye tránsito)', 'Costo acumulado S/', 'Costo promedio por unidad S/', 'Estado del costo'], DB::table('products')->where('tenant_id', $tenant)->orderBy('name'), fn (\stdClass $r) => [$r->sku, $r->name, $r->measure_unit, $unit($r, 'cost_units'), $money($r->cost_value_minor), $r->cost_units > 0 ? $money(ProductUnits::amount((int) $r->cost_value_minor, (int) $r->measure_scale, (int) $r->cost_units)) : 0, $r->cost_complete ? 'Completo' : 'Revisar conteo/costo']];
        }
        if ($scope === 'creditos') {
            $paid = DB::table('payments')->where('tenant_id', $tenant)->where('status', 'verified')->groupBy('order_id')->selectRaw('order_id,sum(amount_minor) AS paid_minor');
            $query = DB::table('orders')->leftJoinSub($paid, 'paid', 'paid.order_id', '=', 'orders.id')->where('orders.tenant_id', $tenant)->where('orders.channel', 'pos')->where('orders.status', 'confirmed')->when($warehouses !== null, fn ($q) => $q->whereIn('orders.warehouse_id', $warehouses))->whereRaw('orders.total_minor-orders.returned_minor-coalesce(paid.paid_minor,0)>0')->orderBy('orders.due_at')->select(['orders.*', DB::raw('coalesce(paid.paid_minor,0) AS paid_minor')]);

            return [['Venta', 'Cliente', 'DNI/RUC', 'Teléfono', 'Fecha de venta', 'Vencimiento', 'Total neto S/', 'Pagado S/', 'Saldo por cobrar S/'], $query, fn (\stdClass $r) => [$r->id, $r->customer_name, $r->customer_document_number, $r->phone, $date((string) $r->created_at), $date((string) ($r->due_at ?? '')), $money($r->total_minor - $r->returned_minor), $money($r->paid_minor), $money($r->total_minor - $r->returned_minor - $r->paid_minor)]];
        }
        if ($scope === 'movimientos_caja') {
            $query = DB::table('cash_entries')->join('cash_sessions', fn ($j) => $j->on('cash_sessions.tenant_id', '=', 'cash_entries.tenant_id')->on('cash_sessions.id', '=', 'cash_entries.cash_session_id'))->join('warehouses', fn ($j) => $j->on('warehouses.tenant_id', '=', 'cash_sessions.tenant_id')->on('warehouses.id', '=', 'cash_sessions.warehouse_id'))->where('cash_entries.tenant_id', $tenant)->when($warehouses !== null, fn ($q) => $q->whereIn('cash_sessions.warehouse_id', $warehouses))->when($cashier !== null, fn ($q) => $q->where('cash_sessions.user_id', $cashier))->orderBy('cash_entries.id')->select(['cash_entries.*', 'warehouses.name as warehouse_name']);

            return [['Movimiento', 'Fecha', 'Caja', 'Almacén', 'Ingreso/retiro S/', 'Motivo'], $query, fn (\stdClass $r) => [$r->id, $date((string) $r->created_at), $r->cash_session_id, $r->warehouse_name, $money($r->amount_minor), $r->reason]];
        }
        if (in_array($scope, ['devoluciones', 'reembolsos'], true)) {
            $table = $scope === 'devoluciones' ? 'returns' : 'refunds';
            $query = DB::table($table);
            if ($table === 'returns') {
                $query->join('order_lines', fn ($j) => $j->on('order_lines.tenant_id', '=', 'returns.tenant_id')->on('order_lines.id', '=', 'returns.order_line_id'))->join('orders', fn ($j) => $j->on('orders.tenant_id', '=', 'returns.tenant_id')->on('orders.id', '=', 'order_lines.order_id'));
            } else {
                $query->join('orders', fn ($j) => $j->on('orders.tenant_id', '=', 'refunds.tenant_id')->on('orders.id', '=', 'refunds.order_id'));
            }
            $query->where("$table.tenant_id", $tenant)->where('orders.channel', 'pos')->when($warehouses !== null, fn ($q) => $q->whereIn('orders.warehouse_id', $warehouses))->orderBy("$table.id");
            if ($table === 'returns') {
                $query->select(['returns.*', 'orders.id as order_id', 'order_lines.name as product_name', 'order_lines.measure_unit', 'order_lines.measure_scale']);

                return [['Devolución', 'Fecha', 'Venta', 'Producto', 'Unidad', 'Cantidad', 'Condición', 'Importe S/', 'Motivo'], $query, fn (\stdClass $r) => [$r->id, $date((string) $r->created_at), $r->order_id, $r->product_name, $r->measure_unit, $unit($r, 'quantity'), $r->condition, $money($r->amount_minor), $r->reason]];
            }
            $query->select(['refunds.*', 'orders.customer_name']);

            return [['Reembolso', 'Fecha', 'Venta', 'Cliente', 'Medio', 'Importe S/', 'Referencia'], $query, fn (\stdClass $r) => [$r->id, $date((string) $r->created_at), $r->order_id, $r->customer_name, $r->method, $money($r->amount_minor), $r->reference]];
        }
        if ($scope === 'detalle_ventas') {
            $query = DB::table('order_lines')->join('orders', fn ($j) => $j->on('orders.tenant_id', '=', 'order_lines.tenant_id')->on('orders.id', '=', 'order_lines.order_id'))
                ->where('order_lines.tenant_id', $tenant)->where('orders.channel', 'pos')->where('orders.status', 'confirmed')
                ->when($warehouses !== null, fn ($q) => $q->whereIn('orders.warehouse_id', $warehouses));
            if ($cashier !== null) {
                $query->whereIn('orders.id', DB::table('payments')->join('cash_sessions', 'cash_sessions.id', '=', 'payments.cash_session_id')->where('payments.tenant_id', $tenant)->where('cash_sessions.user_id', $cashier)->select('payments.order_id'));
            }
            $query->orderBy('order_lines.id')->select(['order_lines.*', 'orders.created_at', 'orders.document_series', 'orders.document_number']);
            $returned = DB::table('returns')->where('tenant_id', $tenant)->groupBy('order_line_id')->selectRaw('order_line_id,sum(amount_minor) AS returned_value_minor');
            $query->leftJoinSub($returned, 'analysis_returns', 'analysis_returns.order_line_id', '=', 'order_lines.id')->addSelect(DB::raw('coalesce(analysis_returns.returned_value_minor,0) AS analysis_returned_minor'));
            app(RetailSalesFacts::class)->decorate($query, $tenant);

            return [['Venta', 'Fecha', 'Comprobante', 'SKU', 'Producto', 'Unidad', 'Cantidad', 'Devuelto', 'Precio S/', 'Descuento S/', 'Importe S/', 'Día', 'Cajero', 'Almacén', 'Devuelto S/', 'Neto S/', 'Cantidad neta', 'Producto (SKU)'], $query,
                fn (\stdClass $r) => [$r->order_id, $date((string) $r->created_at), sprintf('%s-%08d', $r->document_series, $r->document_number), $r->sku, $r->name, $r->measure_unit, $unit($r, 'quantity'), $unit($r, 'returned'), $money($r->unit_minor), $money($r->discount_minor), $money($r->total_minor), ...app(RetailSalesFacts::class)->dimensions($r), $money($r->analysis_returned_minor), $money($r->total_minor - $r->analysis_returned_minor), ($r->quantity - $r->returned) / $r->measure_scale, $r->sku.' - '.$r->name]];
        }
        if ($scope === 'productos') {
            return [['SKU', 'Código de barras', 'Producto', 'Categoría', 'Presentación', 'Unidad', 'Precio S/', 'Stock mínimo', 'Estado'],
                DB::table('products')->where('tenant_id', $tenant)->orderBy('name'),
                fn (\stdClass $row) => [$row->sku, $row->barcode ?? '', $row->name, $row->category, $row->presentation, $row->measure_unit, $money($row->price_minor), $unit($row, 'minimum_stock'), $row->archived ? 'Archivado' : 'Activo']];
        }
        if (in_array($scope, ['ventas', 'pagos', 'caja'], true)) {
            if ($scope === 'ventas') {
                $query = DB::table('orders')->where('orders.tenant_id', $tenant)->where('orders.channel', 'pos')->where('orders.status', 'confirmed')->when($warehouses !== null, fn ($q) => $q->whereIn('orders.warehouse_id', $warehouses));
                if ($cashier !== null) {
                    $query->whereIn('orders.id', DB::table('payments')->join('cash_sessions', 'cash_sessions.id', '=', 'payments.cash_session_id')->where('payments.tenant_id', $tenant)->where('cash_sessions.user_id', $cashier)->select('payments.order_id'));
                }
                $query->select('orders.*');
                app(RetailSalesFacts::class)->decorate($query, $tenant);

                return [['Venta', 'Fecha', 'Tipo', 'Comprobante', 'Cliente', 'DNI/RUC', 'Subtotal S/', 'Descuento S/', 'Total S/', 'Devuelto S/', 'Vuelto S/', 'Día', 'Cajero', 'Almacén', 'Neto S/'], $query->orderBy('orders.created_at'),
                    fn (\stdClass $r) => [$r->id, $date((string) $r->created_at), $r->document_type, sprintf('%s-%08d', $r->document_series, $r->document_number), $r->customer_name, $r->customer_document_number, $money($r->subtotal_minor), $money($r->discount_minor), $money($r->total_minor), $money($r->returned_minor), $money($r->change_minor), ...app(RetailSalesFacts::class)->dimensions($r), $money($r->total_minor - $r->returned_minor)]];
            }
            if ($scope === 'pagos') {
                $query = DB::table('payments')->join('orders', fn ($j) => $j->on('orders.tenant_id', '=', 'payments.tenant_id')->on('orders.id', '=', 'payments.order_id'))
                    ->leftJoin('cash_sessions', fn ($j) => $j->on('cash_sessions.tenant_id', '=', 'payments.tenant_id')->on('cash_sessions.id', '=', 'payments.cash_session_id'))
                    ->where('payments.tenant_id', $tenant)->where('orders.channel', 'pos')->when($warehouses !== null, fn ($q) => $q->whereIn('orders.warehouse_id', $warehouses))
                    ->when($cashier !== null, fn ($q) => $q->where('cash_sessions.user_id', $cashier))->orderBy('payments.id')->select(['payments.*', 'orders.customer_name']);

                return [['Pago', 'Fecha', 'Venta', 'Cliente', 'Medio', 'Importe S/', 'Estado', 'Referencia', 'Caja'], $query,
                    fn (\stdClass $r) => [$r->id, $date((string) $r->created_at), $r->order_id, $r->customer_name, $r->method, $money($r->amount_minor), $r->status, $r->reference ?? '', $r->cash_session_id ?? '']];
            }
            $entries = DB::table('cash_entries')->where('tenant_id', $tenant)->groupBy('cash_session_id')->selectRaw('cash_session_id,sum(amount_minor) AS movements');
            $query = DB::table('cash_sessions')->join('warehouses', fn ($j) => $j->on('warehouses.tenant_id', '=', 'cash_sessions.tenant_id')->on('warehouses.id', '=', 'cash_sessions.warehouse_id'))
                ->leftJoinSub($entries, 'entries', 'entries.cash_session_id', '=', 'cash_sessions.id')->where('cash_sessions.tenant_id', $tenant)
                ->when($warehouses !== null, fn ($q) => $q->whereIn('cash_sessions.warehouse_id', $warehouses))->when($cashier !== null, fn ($q) => $q->where('cash_sessions.user_id', $cashier))->orderBy('cash_sessions.id')
                ->select(['cash_sessions.*', 'warehouses.name as warehouse_name', DB::raw('coalesce(entries.movements,0) AS movements')]);

            return [['Caja', 'Almacén/tienda', 'Usuario', 'Apertura', 'Cierre', 'Fondo S/', 'Movimientos de efectivo S/', 'Esperado S/', 'Contado S/', 'Diferencia S/'], $query,
                fn (\stdClass $r) => [$r->id, $r->warehouse_name, $r->user_id, $date((string) $r->opened_at), $date((string) ($r->closed_at ?? '')), $money($r->opening_minor), $money($r->movements), $money($r->opening_minor + $r->movements), $r->counted_minor === null ? '' : $money($r->counted_minor), $r->counted_minor === null ? '' : $money($r->counted_minor - $r->opening_minor - $r->movements)]];
        }
        $table = match ($scope) {
            'inventario' => 'stock_positions', 'compras' => 'purchases', 'recepciones' => 'receipts', 'traslados' => 'transfers', 'lotes' => 'stock_batches', 'kardex' => 'stock_movements', default => abort(404)
        };
        $query = DB::table($table)->join('products', fn ($j) => $j->on('products.tenant_id', '=', "$table.tenant_id")->on('products.id', '=', "$table.product_id"))->where("$table.tenant_id", $tenant);
        if ($scope === 'traslados') {
            $query->join('warehouses as origin', fn ($j) => $j->on('origin.tenant_id', '=', 'transfers.tenant_id')->on('origin.id', '=', 'transfers.source_id'))
                ->join('warehouses as destination', fn ($j) => $j->on('destination.tenant_id', '=', 'transfers.tenant_id')->on('destination.id', '=', 'transfers.destination_id'))
                ->when($warehouses !== null, fn ($q) => $q->whereIn('transfers.source_id', $warehouses)->whereIn('transfers.destination_id', $warehouses))->orderBy('transfers.id')
                ->select(['transfers.*', 'products.name as product_name', 'products.sku', 'products.measure_unit', 'products.measure_scale', 'origin.name as source_name', 'destination.name as destination_name']);

            return [['Traslado', 'Fecha', 'Producto', 'SKU', 'Unidad', 'Origen', 'Destino', 'Enviadas', 'Recibidas aptas', 'Dañadas', 'En tránsito'], $query,
                fn (\stdClass $r) => [$r->id, $date((string) $r->created_at), $r->product_name, $r->sku, $r->measure_unit, $r->source_name, $r->destination_name, $unit($r, 'quantity'), $unit($r, 'received'), $unit($r, 'damaged'), ($r->quantity - $r->received - $r->damaged) / $r->measure_scale]];
        }
        $query->join('warehouses', fn ($j) => $j->on('warehouses.tenant_id', '=', "$table.tenant_id")->on('warehouses.id', '=', "$table.warehouse_id"))
            ->when($warehouses !== null, fn ($q) => $q->whereIn("$table.warehouse_id", $warehouses))->orderBy("$table.product_id")
            ->select(["$table.*", 'products.name as product_name', 'products.sku', 'products.measure_unit', 'products.measure_scale', 'warehouses.name as warehouse_name']);
        if ($scope === 'inventario') {
            $query->selectRaw('coalesce((SELECT sum(b.quantity-b.blocked) FROM stock_batches b WHERE b.tenant_id=stock_positions.tenant_id AND b.warehouse_id=stock_positions.warehouse_id AND b.product_id=stock_positions.product_id AND b.expires_on < ?::date),0) AS expired_units', [now('America/Lima')->toDateString()]);
        }

        return match ($scope) {
            'compras' => [['Compra', 'Fecha', 'Producto', 'SKU', 'Almacén', 'Unidad', 'Solicitado', 'Recibido', 'Costo unitario S/', 'Costo total S/', 'Estado', 'Referencia'], $query,
                fn (\stdClass $r) => [$r->id, $date((string) $r->created_at), $r->product_name, $r->sku, $r->warehouse_name, $r->measure_unit, $unit($r, 'quantity'), $unit($r, 'received'), $money($r->unit_cost_minor), $money($r->total_cost_minor ?? $r->quantity * $r->unit_cost_minor), $r->status, $r->reference]],
            'inventario' => [['Producto', 'SKU', 'Almacén/tienda', 'Unidad', 'Físico', 'Reservado', 'Bloqueado', 'Asignado offline', 'Vencido sin bloquear', 'Disponible apto'], $query,
                fn (\stdClass $r) => [$r->product_name, $r->sku, $r->warehouse_name, $r->measure_unit, $unit($r, 'physical'), $unit($r, 'reserved'), $unit($r, 'blocked'), $unit($r, 'offline'), $unit($r, 'expired_units'), ($r->physical - $r->reserved - $r->blocked - $r->offline - $r->expired_units) / $r->measure_scale]],
            'recepciones' => [['Recepción', 'Fecha', 'Producto', 'SKU', 'Almacén', 'Unidad', 'Cantidad', 'Costo por unidad S/', 'Costo total S/', 'Proveedor', 'Referencia', 'Lote', 'Vencimiento'], $query,
                fn (\stdClass $r) => [$r->id, $date((string) $r->created_at), $r->product_name, $r->sku, $r->warehouse_name, $r->measure_unit, $unit($r, 'quantity'), $money($r->unit_cost_minor), $money($r->cost_value_minor ?? $r->unit_cost_minor * $r->quantity), $r->supplier, $r->reference, $r->batch_code, $r->expires_on ?? '']],
            'lotes' => [['Lote interno', 'Producto', 'SKU', 'Almacén', 'Unidad', 'Lote proveedor', 'Vencimiento', 'Saldo físico', 'Bloqueado', 'Estado'], $query,
                fn (\stdClass $r) => [$r->id, $r->product_name, $r->sku, $r->warehouse_name, $r->measure_unit, $r->batch_code, $r->expires_on ?? '', $unit($r, 'quantity'), $unit($r, 'blocked'), $r->expires_on && $r->expires_on < now('America/Lima')->toDateString() ? 'Vencido - no vender' : 'Vigente']],
            'kardex' => [['Movimiento', 'Fecha', 'Producto', 'SKU', 'Almacén', 'Unidad', 'Operación', 'Ingreso/salida', 'Reserva', 'Bloqueo', 'Motivo', 'Referencia'], $query,
                fn (\stdClass $r) => [$r->id, $date((string) $r->created_at), $r->product_name, $r->sku, $r->warehouse_name, $r->measure_unit, $r->kind, $unit($r, 'quantity'), $unit($r, 'reserved_delta'), $unit($r, 'blocked_delta'), $r->reason, $r->reference ?? '']],
        };
    }
}
