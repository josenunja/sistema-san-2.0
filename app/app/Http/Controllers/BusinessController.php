<?php

namespace App\Http\Controllers;

use App\Services\BusinessLimits;
use App\Services\Commerce;
use App\Services\DesktopBackupStatus;
use App\Services\Invitations;
use App\Services\PaymentMethods;
use App\Services\Purchasing;
use App\Services\RetailTerminal;
use App\Services\ScheduledPrices;
use App\Services\WarehouseAccess;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BusinessController extends Controller
{
    private const SECTIONS = ['resumen', 'inventario', 'compras', 'pedidos', 'pos', 'caja', 'clientes', 'promociones', 'configuracion', 'auditoria', 'reportes'];

    private function allowed(Request $request, string $action): void
    {
        $role = $request->attributes->get('membership')->role;
        $allowed = match ($role) {
            'owner' => true,
            'cashier' => in_array($action, ['pedidos', 'pos', 'caja', 'clientes', 'reportes', 'open_cash', 'close_cash', 'pos_sale', 'payment', 'customer'], true),
            'warehouse' => in_array($action, ['inventario', 'reportes', 'receipt', 'transfer', 'receive_transfer'], true),
            default => false,
        };
        abort_unless($allowed, 403);
    }

    public function index(Request $request, string $slug, string $section = 'resumen'): Response
    {
        abort_unless(in_array($section, self::SECTIONS, true), 404);
        abort_if($section === 'reportes' && ! config('business.retail_only'), 404);
        $this->allowed($request, $section);
        $tenant = $request->attributes->get('tenant');
        $id = (int) $tenant->id;
        $warehouseIds = app(WarehouseAccess::class)->ids($id);
        $data = ['internalDocumentsOnly' => (bool) config('business.internal_documents_only') && ! config('business.demo_receipts')];
        if ($request->attributes->get('membership')->role === 'owner') {
            $data['backupStatus'] = app(DesktopBackupStatus::class)->read();
        }
        if (config('business.retail_only')) {
            $data['retailSettings'] = json_decode($tenant->settings, true) ?: [];
        }
        $pages = [];
        if (in_array($section, ['inventario', 'compras', 'pos'], true)) {
            $unitColumns = config('business.retail_only') ? ['measure_unit', 'measure_scale', 'presentation'] : [];
            $data['products'] = DB::table('products')->where('tenant_id', $id)->where('archived', false)->orderBy('name')->limit(500)->get(['id', 'name', 'sku', 'barcode', 'price_minor', 'minimum_stock', 'category', ...$unitColumns]);
            if ($section === 'pos') {
                app(ScheduledPrices::class)->decorate($id, $data['products'], 'pos');
                $data['stock'] = DB::table('stock_positions')->where('tenant_id', $id)->when($warehouseIds !== null, fn ($q) => $q->whereIn('warehouse_id', $warehouseIds))->get();
            }
            if (config('business.retail_only')) {
                $data['expiredStock'] = DB::table('stock_batches')->where('tenant_id', $id)->when($warehouseIds !== null, fn ($q) => $q->whereIn('warehouse_id', $warehouseIds))->where('expires_on', '<', now('America/Lima')->toDateString())->groupBy('warehouse_id', 'product_id')->selectRaw('warehouse_id,product_id,sum(quantity-blocked) AS quantity')->get();
            }
        }
        if ($section === 'inventario') {
            $filters = $request->validate(['warehouse' => 'nullable|integer|min:1', 'stock' => 'nullable|in:restock', 'view' => 'nullable|in:existencias,almacenes,recepciones,traslados,kardex,lotes']);
            $data['inventoryView'] = $filters['view'] ?? 'existencias';
            $warehouse = isset($filters['warehouse']) ? (int) $filters['warehouse'] : null;
            if ($warehouse !== null) {
                app(WarehouseAccess::class)->check($id, $warehouse);
            }
            $available = 'stock_positions.physical - stock_positions.reserved - stock_positions.blocked - stock_positions.offline';
            $availabilityBindings = [];
            if (config('business.retail_only')) {
                $available .= ' - coalesce((SELECT sum(b.quantity-b.blocked) FROM stock_batches b WHERE b.tenant_id=stock_positions.tenant_id AND b.warehouse_id=stock_positions.warehouse_id AND b.product_id=stock_positions.product_id AND b.expires_on < ?::date),0)';
                $availabilityBindings = [now('America/Lima')->toDateString()];
            }
            $data['stockFilters'] = $filters;
            $stockPage = DB::table('stock_positions')
                ->join('products', fn ($join) => $join->on('products.tenant_id', '=', 'stock_positions.tenant_id')->on('products.id', '=', 'stock_positions.product_id'))
                ->join('warehouses', fn ($join) => $join->on('warehouses.tenant_id', '=', 'stock_positions.tenant_id')->on('warehouses.id', '=', 'stock_positions.warehouse_id'))
                ->where('stock_positions.tenant_id', $id)
                ->when($warehouseIds !== null, fn ($q) => $q->whereIn('stock_positions.warehouse_id', $warehouseIds))
                ->when($warehouse !== null, fn ($q) => $q->where('stock_positions.warehouse_id', $warehouse))
                ->when(($filters['stock'] ?? null) === 'restock', fn ($q) => $q->where('products.archived', false)->whereRaw("($available) <= products.minimum_stock", $availabilityBindings))
                ->orderBy('products.name')->orderBy('stock_positions.product_id')->orderBy('stock_positions.warehouse_id')
                ->select(['stock_positions.*', 'products.name as product_name', 'products.sku', 'products.minimum_stock', 'warehouses.name as warehouse_name', ...(config('business.retail_only') ? ['products.measure_unit', 'products.measure_scale'] : [])])->selectRaw("($available) AS available", $availabilityBindings)
                ->paginate(25, ['*'], 'stock_page')->withQueryString();
            $data['stock'] = $stockPage->getCollection();
            $data['stockLinks'] = $stockPage->linkCollection();
            $movementPage = DB::table('stock_movements')
                ->join('products', fn ($join) => $join->on('products.tenant_id', '=', 'stock_movements.tenant_id')->on('products.id', '=', 'stock_movements.product_id'))
                ->where('stock_movements.tenant_id', $id)
                ->when($warehouseIds !== null, fn ($q) => $q->whereIn('stock_movements.warehouse_id', $warehouseIds))
                ->when($warehouse !== null, fn ($q) => $q->where('stock_movements.warehouse_id', $warehouse))
                ->orderByDesc('stock_movements.id')->paginate(50, ['stock_movements.*', 'products.name as product_name', ...(config('business.retail_only') ? ['products.measure_unit', 'products.measure_scale'] : [])], 'movement_page')->withQueryString();
            $data['movements'] = $movementPage->getCollection();
            $pages[] = ['label' => 'Movimientos', 'links' => $movementPage->appends(['view' => 'kardex'])->linkCollection()];
            $data['transfers'] = DB::table('transfers')->where('tenant_id', $id)->when($warehouseIds !== null, fn ($q) => $q->whereIn('source_id', $warehouseIds)->whereIn('destination_id', $warehouseIds))->whereRaw('received + damaged < quantity')->orderBy('id')->get();
            $transferPage = DB::table('transfers')
                ->join('products', fn ($join) => $join->on('products.tenant_id', '=', 'transfers.tenant_id')->on('products.id', '=', 'transfers.product_id'))
                ->join('warehouses as origin', fn ($join) => $join->on('origin.tenant_id', '=', 'transfers.tenant_id')->on('origin.id', '=', 'transfers.source_id'))
                ->join('warehouses as destination', fn ($join) => $join->on('destination.tenant_id', '=', 'transfers.tenant_id')->on('destination.id', '=', 'transfers.destination_id'))
                ->where('transfers.tenant_id', $id)
                ->when($warehouseIds !== null, fn ($q) => $q->whereIn('transfers.source_id', $warehouseIds)->whereIn('transfers.destination_id', $warehouseIds))
                ->orderByDesc('transfers.id')->paginate(25, ['transfers.*', 'products.name as product_name', 'origin.name as source_name', 'destination.name as destination_name', ...(config('business.retail_only') ? ['products.measure_unit', 'products.measure_scale'] : [])], 'transfer_page')->withQueryString();
            $data['transferHistory'] = $transferPage->getCollection();
            $data['transferLinks'] = $transferPage->appends(['view' => 'traslados'])->linkCollection();
            if (config('business.retail_only')) {
                $batchPage = DB::table('stock_batches')->join('products', fn ($join) => $join->on('products.tenant_id', '=', 'stock_batches.tenant_id')->on('products.id', '=', 'stock_batches.product_id'))
                    ->join('warehouses', fn ($join) => $join->on('warehouses.tenant_id', '=', 'stock_batches.tenant_id')->on('warehouses.id', '=', 'stock_batches.warehouse_id'))
                    ->where('stock_batches.tenant_id', $id)->where('stock_batches.quantity', '>', 0)
                    ->when($warehouseIds !== null, fn ($q) => $q->whereIn('stock_batches.warehouse_id', $warehouseIds))
                    ->when($warehouse !== null, fn ($q) => $q->where('stock_batches.warehouse_id', $warehouse))
                    ->orderByRaw('expires_on ASC NULLS LAST')->orderBy('stock_batches.id')->paginate(50, ['stock_batches.*', 'products.name as product_name', 'products.measure_unit', 'products.measure_scale', 'warehouses.name as warehouse_name'], 'batch_page')->withQueryString();
                $data['batches'] = $batchPage->getCollection();
                $data['batchLinks'] = $batchPage->appends(['view' => 'lotes'])->linkCollection();
            }
        }
        if ($section === 'compras') {
            $data['suppliers'] = DB::table('suppliers')->where('tenant_id', $id)->orderBy('name')->get();
            $purchasePage = DB::table('purchases')->where('tenant_id', $id)->orderByDesc('id')->paginate(25, ['*'], 'purchase_page')->withQueryString();
            $data['purchases'] = $purchasePage->getCollection();
            $pages[] = ['label' => 'Compras', 'links' => $purchasePage->linkCollection()];
            $receiptPage = DB::table('purchase_receipts')->where('tenant_id', $id)->orderByDesc('id')->paginate(25, ['*'], 'receipt_page')->withQueryString();
            $data['purchaseReceipts'] = $receiptPage->getCollection();
            $pages[] = ['label' => 'Recepciones', 'links' => $receiptPage->linkCollection()];
        }
        if ($section === 'pedidos') {
            $data = [...$data, ...$this->orderList($id, $warehouseIds, $request)];
        }
        if (in_array($section, ['pos', 'caja'], true)) {
            $data['cashSessions'] = DB::table('cash_sessions')->where('tenant_id', $id)->where('user_id', $request->user()->id)->when(config('desktop.installed'), fn ($query) => $query->where('terminal_number', app(RetailTerminal::class)->number()))->orderByDesc('id')->limit(30)->get()->map(function ($cash) use ($id) {
                $cash->expected_minor = $cash->opening_minor + (int) DB::table('cash_entries')->where('tenant_id', $id)->where('cash_session_id', $cash->id)->sum('amount_minor');

                return $cash;
            });
            $data['cashEntries'] = DB::table('cash_entries')->join('cash_sessions', 'cash_sessions.id', '=', 'cash_entries.cash_session_id')->where('cash_entries.tenant_id', $id)->where('cash_sessions.user_id', $request->user()->id)->orderByDesc('cash_entries.id')->limit(100)->get(['cash_entries.*']);
            if (config('business.retail_only')) {
                $data['cashByMethod'] = DB::table('payments')->join('cash_sessions', fn ($j) => $j->on('cash_sessions.tenant_id', '=', 'payments.tenant_id')->on('cash_sessions.id', '=', 'payments.cash_session_id'))->where('payments.tenant_id', $id)->where('cash_sessions.user_id', $request->user()->id)->where('payments.status', 'verified')->groupBy('payments.cash_session_id', 'payments.method')->orderByDesc('payments.cash_session_id')->selectRaw('payments.cash_session_id,payments.method,sum(payments.amount_minor) AS total_minor')->get();
            }
        }
        if (in_array($section, ['pos', 'clientes'], true)) {
            $data['customers'] = DB::table('customers')->where('tenant_id', $id)->orderBy('name')->limit(500)->get();
        }
        if ($section === 'clientes') {
            $paid = $this->paymentsByOrder($id);
            $history = DB::table('orders')->leftJoinSub($paid, 'paid', 'paid.order_id', '=', 'orders.id')->where('orders.tenant_id', $id)->where('orders.status', 'confirmed')->whereNotNull('customer_id')->groupBy('customer_id')->selectRaw('customer_id, count(*) as purchases_count, max(orders.created_at) as last_purchase_at, sum(total_minor-returned_minor) as spent_minor, sum(greatest(0,total_minor-returned_minor-coalesce(paid.paid_minor,0))) as debt_minor');
            $customerPage = DB::table('customers')->leftJoinSub($history, 'history', 'history.customer_id', '=', 'customers.id')->where('customers.tenant_id', $id)->when($request->filled('clientq'), fn ($q) => $q->where('customers.name', 'ilike', '%'.mb_substr((string) $request->query('clientq'), 0, 100).'%'))->orderBy('customers.name')->paginate(25, ['customers.*', 'history.purchases_count', 'history.last_purchase_at', 'history.spent_minor', 'history.debt_minor'], 'customer_page')->withQueryString();
            $data['customers'] = $customerPage->getCollection();
            $pages[] = ['label' => 'Clientes', 'links' => $customerPage->linkCollection()];
        }
        if (in_array($section, ['promociones', 'configuracion'], true)) {
            $data['priceRules'] = DB::table('price_rules')->where('tenant_id', $id)->orderByDesc('id')->get();
            $data['zones'] = DB::table('delivery_zones')->where('tenant_id', $id)->orderBy('name')->get();
            $data['slots'] = DB::table('delivery_slots')->where('tenant_id', $id)->orderByDesc('starts_at')->limit(100)->get();
        }
        if ($section === 'promociones') {
            $data['coupons'] = DB::table('coupons')->where('tenant_id', $id)->orderByDesc('id')->get();
        }
        if ($section === 'auditoria') {
            $data['audit'] = DB::table('audit_entries')->where('tenant_id', $id)->orderByDesc('id')->paginate(50);
        }
        if ($section === 'configuracion') {
            $data['limits'] = app(BusinessLimits::class)->usage($id);
            $data['singleBusiness'] = (bool) config('business.single');
            $data['settings'] = json_decode($tenant->settings, true) ?: [];
            $data['versions'] = DB::table('storefront_versions')->where('tenant_id', $id)->orderByDesc('id')->limit(30)->get(['id', 'published_at', 'created_at']);
            $data['members'] = DB::table('memberships')->join('users', 'users.id', '=', 'memberships.user_id')->where('memberships.tenant_id', $id)->get(['users.id', 'users.name', 'users.email', 'memberships.role', 'memberships.warehouse_ids']);
            $data['invitations'] = app(Invitations::class)->listing($id);
        }
        if ($section === 'resumen') {
            $data['report'] = $this->report($id, $request);
        }

        $data['pages'] = $pages;

        return Inertia::render('Business', ['tenant' => ['id' => $tenant->id, 'name' => $tenant->name, 'slug' => $slug], 'section' => $section, 'role' => $request->attributes->get('membership')->role, 'warehouses' => DB::table('warehouses')->where('tenant_id', $id)->when($warehouseIds !== null, fn ($q) => $q->whereIn('id', $warehouseIds))->orderBy('name')->get(), 'data' => $data]);
    }

    /** @param list<int>|null $warehouseIds
     * @return array<string, mixed>
     */
    private function orderList(int $tenant, ?array $warehouseIds, Request $request): array
    {
        $filters = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
            'channel' => 'nullable|in:web,pos,offline',
            'order_status' => 'nullable|in:reserved,confirmed,cancelled,expired',
            'delivery_status' => 'nullable|in:pending,preparing,ready,delivered',
            'payment_status' => 'nullable|in:unpaid,under_review,partial,paid,not_applicable',
        ]);
        if (config('business.retail_only')) {
            $filters['channel'] = 'pos';
        }
        $paymentStatus = "CASE
            WHEN orders.status IN ('cancelled', 'expired') THEN 'not_applicable'
            WHEN coalesce(paid.paid_minor, 0) >= orders.total_minor - orders.returned_minor THEN 'paid'
            WHEN coalesce(paid.pending, 0) > 0 THEN 'under_review'
            WHEN paid.paid_minor > 0 THEN 'partial'
            ELSE 'unpaid' END";
        $orders = DB::table('orders')->leftJoinSub($this->paymentsByOrder($tenant), 'paid', 'paid.order_id', '=', 'orders.id')
            ->where('orders.tenant_id', $tenant)
            ->when($warehouseIds !== null, fn ($q) => $q->whereIn('orders.warehouse_id', $warehouseIds))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->where('orders.created_at', '>=', Carbon::parse($date, 'America/Lima')->startOfDay()->toIso8601String()))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->where('orders.created_at', '<', Carbon::parse($date, 'America/Lima')->addDay()->startOfDay()->toIso8601String()))
            ->when($filters['channel'] ?? null, fn ($q, $channel) => $q->where('orders.channel', $channel))
            ->when($filters['order_status'] ?? null, fn ($q, $status) => $q->where('orders.status', $status))
            ->when($filters['delivery_status'] ?? null, fn ($q, $status) => $q->where('orders.status', 'confirmed')->where('orders.delivery_status', $status))
            ->when($filters['payment_status'] ?? null, fn ($q, $status) => $q->whereRaw("($paymentStatus) = ?", [$status]))
            ->orderByDesc('orders.created_at')->orderByDesc('orders.id')
            ->paginate(25, ['orders.id', 'orders.customer_name', 'orders.created_at', 'orders.channel', 'orders.status', 'orders.delivery_status', 'orders.total_minor', DB::raw("($paymentStatus) AS payment_status")])
            ->withQueryString();

        return ['orders' => $orders, 'orderFilters' => $filters];
    }

    private function paymentsByOrder(int $tenant): Builder
    {
        return DB::table('payments')->where('tenant_id', $tenant)->whereIn('status', ['verified', 'pending'])->groupBy('order_id')
            ->selectRaw("order_id, SUM(amount_minor) FILTER (WHERE status = 'verified') AS paid_minor, COUNT(*) FILTER (WHERE status = 'pending') AS pending");
    }

    /**
     * @return array<string, mixed>
     */
    public function report(int $tenant, Request $request): array
    {
        $range = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from']);
        $today = now('America/Lima');
        $start = Carbon::parse($range['from'] ?? $today->copy()->startOfMonth()->toDateString(), 'America/Lima')->startOfDay();
        $end = Carbon::parse($range['to'] ?? $today->toDateString(), 'America/Lima')->endOfDay();
        if ($start->gt($end)) {
            throw ValidationException::withMessages(['to' => 'La fecha final debe ser igual o posterior a la inicial.']);
        }
        $period = [$start->toIso8601String(), $end->format('Y-m-d\TH:i:s.uP')];
        $days = (int) $start->diffInDays($end->copy()->addDay()->startOfDay());
        $orders = $this->salesInPeriod($tenant, $period);
        $summary = (clone $orders)->selectRaw('COUNT(*) AS sale_count, COALESCE(SUM(orders.subtotal_minor), 0) AS gross, COALESCE(SUM(orders.discount_minor), 0) AS discounts, COALESCE(SUM(orders.delivery_minor), 0) AS delivery')->first();
        $gross = (int) ($summary->gross ?? 0);
        $discounts = (int) ($summary->discounts ?? 0);
        $delivery = (int) ($summary->delivery ?? 0);
        $saleCount = (int) ($summary->sale_count ?? 0);
        $confirmed = $gross - $discounts + $delivery;
        $ids = (clone $orders)->select('orders.id');
        // Returns are recorded by their own event date rather than rewriting old periods.
        $returnQuery = DB::table('returns')->where('tenant_id', $tenant)->whereBetween('created_at', $period);
        $returns = (int) (clone $returnQuery)->sum('amount_minor');
        $cost = (int) DB::table('order_lines')->where('tenant_id', $tenant)->whereIn('order_id', $ids)->sum('cost_minor');
        $returnedCost = (int) (clone $returnQuery)->sum('cost_minor');
        $unknown = DB::table('order_lines')->where('tenant_id', $tenant)->whereIn('order_id', $ids)->whereNull('cost_minor')->count();
        $unknown += (clone $returnQuery)->whereNull('cost_minor')->count();
        $paymentMix = DB::table('payments')->where('tenant_id', $tenant)->where('status', 'verified')->whereBetween('verified_at', $period)
            ->selectRaw('method, SUM(amount_minor) AS amount_minor')->groupBy('method')->orderByDesc('amount_minor')->orderBy('method')->get()
            ->map(fn ($payment) => ['method' => (string) $payment->method, 'amount_minor' => (int) $payment->amount_minor])->all();
        $collections = array_sum(array_column($paymentMix, 'amount_minor'));
        $refunds = (int) DB::table('refunds')->where('tenant_id', $tenant)->whereBetween('created_at', $period)->sum('amount_minor');
        $debt = DB::table('orders')->leftJoinSub($this->paymentsByOrder($tenant), 'paid', 'paid.order_id', '=', 'orders.id')
            ->where('orders.tenant_id', $tenant)->where('orders.status', 'confirmed')
            ->sum(DB::raw('greatest(0, orders.total_minor - orders.returned_minor - coalesce(paid.paid_minor, 0))'));
        $expenses = (int) DB::table('expenses')->where('tenant_id', $tenant)->whereBetween('created_at', $period)->sum('amount_minor');
        $lossQuery = DB::table('stock_movements')->where('tenant_id', $tenant)->where('kind', 'inventory_loss')->whereBetween('created_at', $period);
        $loss = -(int) (clone $lossQuery)->sum('pool_value_delta_minor');
        $unknown += (clone $lossQuery)->whereNull('pool_value_delta_minor')->count();

        $previousStart = $start->copy()->subDays($days);
        $previousEnd = $start->copy()->subDay()->endOfDay();
        $previousPeriod = [$previousStart->toIso8601String(), $previousEnd->format('Y-m-d\TH:i:s.uP')];
        $previousConfirmed = (int) $this->salesInPeriod($tenant, $previousPeriod)->sum('orders.total_minor');
        $previousReturns = (int) DB::table('returns')->where('tenant_id', $tenant)->whereBetween('created_at', $previousPeriod)->sum('amount_minor');
        $net = $confirmed - $returns;
        $profit = $net - $cost + $returnedCost;

        return [
            'from' => $start->toDateString(), 'to' => $end->toDateString(),
            'gross_minor' => $gross, 'discount_minor' => $discounts, 'returns_minor' => $returns,
            'delivery_minor' => $delivery, 'net_minor' => $net, 'collections_minor' => $collections,
            'refunds_minor' => $refunds, 'debt_minor' => (int) $debt, 'cost_minor' => $cost - $returnedCost,
            'gross_profit_minor' => $unknown ? null : $profit, 'expenses_minor' => $expenses,
            'inventory_loss_minor' => $loss, 'management_result_minor' => $unknown ? null : $profit - $expenses - $loss,
            'missing_cost_lines' => $unknown, 'sales_count' => $saleCount,
            'average_ticket_minor' => $saleCount ? (int) round($confirmed / $saleCount) : null,
            'previous' => ['from' => $previousStart->toDateString(), 'to' => $previousEnd->toDateString(), 'net_minor' => $previousConfirmed - $previousReturns],
            'trend' => $this->salesTrend($orders, $start, $days),
            'payment_mix' => $paymentMix,
            'channel_mix' => (clone $orders)->groupBy('orders.channel')->orderByDesc('amount_minor')->orderBy('orders.channel')
                ->selectRaw('orders.channel, COUNT(*) AS sales_count, SUM(orders.total_minor) AS amount_minor')->get()
                ->map(fn ($row) => ['channel' => $row->channel, 'sales_count' => (int) $row->sales_count, 'amount_minor' => (int) $row->amount_minor])->all(),
            'top_products' => DB::table('order_lines')
                ->join('products', fn ($join) => $join->on('products.id', '=', 'order_lines.product_id')->on('products.tenant_id', '=', 'order_lines.tenant_id'))
                ->where('order_lines.tenant_id', $tenant)->whereIn('order_id', $ids)
                ->groupBy('products.id', 'products.name', 'products.sku')
                ->selectRaw('products.id, products.name, products.sku, SUM(order_lines.quantity) AS units, SUM(order_lines.total_minor) AS amount_minor, CASE WHEN COUNT(order_lines.cost_minor) = COUNT(*) THEN SUM(order_lines.total_minor - order_lines.cost_minor) END AS profit_minor')
                ->orderByDesc('amount_minor')->orderBy('products.id')->limit(10)->get()
                ->map(fn ($row) => ['id' => (int) $row->id, 'name' => $row->name, 'sku' => $row->sku, 'units' => (int) $row->units, 'amount_minor' => (int) $row->amount_minor, 'profit_minor' => $row->profit_minor === null ? null : (int) $row->profit_minor])->all(),
        ];
    }

    /** @param array{string, string} $period */
    private function salesInPeriod(int $tenant, array $period): Builder
    {
        return DB::table('orders')->join('sales', function ($join) {
            $join->on('sales.order_id', '=', 'orders.id')->on('sales.tenant_id', '=', 'orders.tenant_id');
        })->where('orders.tenant_id', $tenant)->when(config('business.retail_only'), fn ($q) => $q->where('orders.channel', 'pos'))->whereBetween('sales.confirmed_at', $period);
    }

    /** @return list<array{from: string, to: string, amount_minor: int}> */
    private function salesTrend(Builder $orders, Carbon $start, int $days): array
    {
        $step = intdiv($days + 7, 8);
        $totals = (clone $orders)->selectRaw("((sales.confirmed_at AT TIME ZONE 'America/Lima')::date - CAST(? AS date)) / CAST(? AS integer) AS bucket, SUM(orders.total_minor) AS amount", [$start->toDateString(), $step])
            ->groupBy('bucket')->pluck('amount', 'bucket');
        $trend = [];
        for ($offset = 0; $offset < $days; $offset += $step) {
            $trend[] = [
                'from' => $start->copy()->addDays($offset)->toDateString(),
                'to' => $start->copy()->addDays(min($offset + $step, $days) - 1)->toDateString(),
                'amount_minor' => (int) ($totals[intdiv($offset, $step)] ?? 0),
            ];
        }

        return $trend;
    }

    public function mutate(Request $request, Commerce $commerce): RedirectResponse
    {
        $base = $request->validate(['action' => 'required|string', 'key' => 'required|uuid']);
        $action = $base['action'];
        $this->allowed($request, $action);
        $tenant = (int) $request->attributes->get('tenant')->id;
        $rules = match ($action) {
            'price_rule' => ['name' => 'required|string|max:120', 'percent' => 'required|integer|min:1|max:100', 'product_id' => 'nullable|integer', 'category' => 'nullable|string|max:100', 'channel' => ['nullable', Rule::in(['web', 'pos'])], 'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at'],
            'delivery_zone' => ['name' => 'required|string|max:120', 'method' => ['required', Rule::in(['pickup', 'delivery', 'courier', 'shipping'])], 'address' => 'nullable|string|max:300', 'fee_minor' => 'required|integer|min:0|max:999999999'],
            'delivery_slot' => ['method' => ['required', Rule::in(['pickup', 'delivery', 'courier', 'shipping'])], 'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at', 'capacity' => 'required|integer|min:1|max:10000'],
            'toggle_option' => ['kind' => ['required', Rule::in(['price_rules', 'delivery_zones', 'delivery_slots'])], 'id' => 'required|integer', 'enabled' => 'required|boolean'],
            'purchase_document' => ['supplier_id' => 'required|integer', 'warehouse_id' => 'required|integer', 'reference' => 'required|string|max:120', 'additional_minor' => 'required|integer|min:0|max:999999999', 'discount_minor' => 'required|integer|min:0|max:999999999', 'lines' => 'required|array|min:1|max:100', 'lines.*.product_id' => 'required|integer|distinct', 'lines.*.quantity' => 'required|integer|min:1|max:1000000', 'lines.*.unit_cost_minor' => 'required|integer|min:0|max:999999999'],
            'reopen_cash' => ['cash_session_id' => 'required|integer', 'reason' => 'required|string|min:5|max:300'],
            'warehouse' => ['name' => 'required|string|max:120', 'branch' => 'required|string|max:120'],
            'receipt' => ['warehouse_id' => 'required|integer', 'product_id' => 'required|integer', 'quantity' => 'required|integer|min:1|max:1000000000', 'unit_cost_minor' => 'required|integer|min:0|max:999999999', 'supplier' => 'required|string|max:160', 'reference' => 'required|string|max:120', 'batch_code' => 'nullable|string|max:80', 'expires_on' => 'nullable|date_format:Y-m-d|after_or_equal:'.now('America/Lima')->toDateString()],
            'transfer' => ['source_id' => 'required|integer', 'destination_id' => 'required|integer', 'product_id' => 'required|integer', 'quantity' => 'required|integer|min:1|max:1000000'],
            'receive_transfer' => ['transfer_id' => 'required|integer', 'quantity' => 'required|integer|min:1|max:1000000', 'damaged' => 'nullable|integer|min:0|max:1000000'],
            'supplier' => ['name' => 'required|string|max:160', 'reference' => 'nullable|string|max:40', 'contact' => 'nullable|string|max:160'],
            'purchase' => ['supplier_id' => 'required|integer', 'warehouse_id' => 'required|integer', 'product_id' => 'required|integer', 'reference' => 'required|string|max:120', 'quantity' => 'required|integer|min:1|max:1000000', 'unit_cost_minor' => 'required|integer|min:0|max:999999999'],
            'purchase_confirm', 'purchase_close' => ['purchase_id' => 'required|integer'],
            'purchase_receive' => ['purchase_id' => 'required|integer', 'quantity' => 'required|integer|min:1|max:1000000000', 'batch_code' => 'nullable|string|max:80', 'expires_on' => 'nullable|date_format:Y-m-d|after_or_equal:'.now('America/Lima')->toDateString()],
            'purchase_reverse' => ['purchase_id' => 'required|integer', 'receipt_id' => 'required|integer', 'reason' => 'required|string|min:5|max:300'],
            'stock_adjust' => ['warehouse_id' => 'required|integer', 'product_id' => 'required|integer', 'quantity' => 'required|integer|min:1|max:1000000', 'mode' => ['required', Rule::in(['block', 'unblock', 'damage'])], 'reason' => 'required|string|min:5|max:300'],
            'stock_count' => ['warehouse_id' => 'required|integer', 'product_id' => 'required|integer', 'expected_physical' => 'required|integer|min:0|max:1000000000', 'counted_physical' => 'required|integer|min:0|max:1000000000', 'reason' => 'required|string|min:5|max:300'],
            'expense' => ['amount_minor' => 'required|integer|min:1|max:999999999', 'category' => 'required|string|max:80', 'reason' => 'required|string|min:5|max:300', 'cash_session_id' => 'nullable|integer'],
            'customer' => ['name' => 'required|string|max:160', 'phone' => 'nullable|string|max:30', 'email' => 'nullable|email|max:254', 'address' => 'nullable|string|max:1000', 'marketing_consent' => 'required|boolean', 'credit_limit_minor' => 'nullable|integer|min:0|max:999999999', 'credit_days' => 'nullable|integer|min:0|max:365'],
            'customer_credit' => ['customer_id' => 'required|integer', 'credit_limit_minor' => 'required|integer|min:0|max:999999999', 'credit_days' => 'required|integer|min:0|max:365'],
            'coupon' => ['code' => 'required|regex:/^[A-Za-z0-9_-]{3,40}$/', 'percent' => 'required|integer|min:1|max:100', 'amount_minor' => 'nullable|integer|min:1|max:999999999', 'category' => 'nullable|string|max:100', 'product_id' => 'nullable|integer', 'channel' => ['nullable', Rule::in(['web', 'pos'])], 'per_customer' => 'nullable|integer|min:1|max:1000000', 'minimum_minor' => 'required|integer|min:0|max:999999999', 'usage_limit' => 'required|integer|min:1|max:1000000', 'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at'],
            'open_cash' => ['warehouse_id' => 'required|integer', 'opening_minor' => 'required|integer|min:0|max:999999999'],
            'close_cash' => ['cash_session_id' => 'required|integer', 'counted_minor' => 'required|integer|min:0|max:999999999'],
            'cash_movement' => ['cash_session_id' => 'required|integer', 'amount_minor' => 'required|integer|not_in:0|min:-999999999|max:999999999', 'reason' => 'required|string|min:5|max:300'],
            'pos_sale' => [...self::orderRules(), 'cash_session_id' => 'required|integer', 'delivered_now' => 'sometimes|boolean|prohibited_unless:delivery_method,pickup'],
            'payment' => ['order_id' => 'required|uuid', 'amount_minor' => 'required|integer|min:1|max:999999999', 'method' => ['required', Rule::in(PaymentMethods::all())], 'cash_session_id' => 'nullable|integer', 'reference' => 'nullable|string|max:120'],
            'verify_payment' => ['payment_id' => 'required|integer', 'accept' => 'required|boolean'],
            'confirm' => ['order_id' => 'required|uuid'],
            'cancel' => ['order_id' => 'required|uuid', 'reason' => 'required|string|min:5|max:300'],
            'delivery' => ['order_id' => 'required|uuid', 'status' => ['required', Rule::in(['preparing', 'ready', 'delivered'])]],
            'return' => ['line_id' => 'required|integer', 'quantity' => 'required|integer|min:1|max:1000000', 'condition' => ['required', Rule::in(['available', 'damaged'])], 'reason' => 'required|string|min:5|max:300'],
            'refund' => ['order_id' => 'required|uuid', 'amount_minor' => 'required|integer|min:1|max:999999999', 'method' => ['required', Rule::in(PaymentMethods::all())], 'cash_session_id' => 'nullable|integer', 'reference' => 'required|string|min:5|max:120'],
            'retail_settings' => ['legal_name' => 'required|string|max:160', 'ruc' => 'nullable|digits:11', 'address' => 'nullable|string|max:300', 'phone' => 'nullable|string|max:30', 'receipt_footer' => 'nullable|string|max:300', 'retail_payment_methods' => 'required|array|min:1|max:7', 'retail_payment_methods.*' => ['required', Rule::in(PaymentMethods::all())]],
            'settings' => ['whatsapp' => ['nullable', 'regex:/^[1-9][0-9]{7,14}$/'], 'tagline' => 'nullable|string|max:300', 'yape_instructions' => 'nullable|string|max:500', 'bcp_instructions' => 'nullable|string|max:500', 'delivery_minor' => 'nullable|integer|min:0|max:999999999', 'theme' => ['required', Rule::in(['verde', 'azul', 'violeta'])], 'publication' => ['required', Rule::in(['draft', 'publish'])]],
            'restore_settings' => ['version_id' => 'required|integer'],
            default => abort(404),
        };
        $data = $request->validate($rules);
        if (in_array($action, ['settings', 'retail_settings', 'restore_settings', 'refund', 'reopen_cash'], true)) {
            abort_unless($request->session()->has('auth.password_confirmed_at') && time() - $request->session()->get('auth.password_confirmed_at') < 10800, 403, 'Confirma nuevamente tu contraseña en configuración de seguridad.');
        }
        $result = $commerce->run($tenant, $base['key'], $action, ['actor' => $request->user()->id, ...$data], function () use ($tenant, $action, $data, $commerce, $request) {
            return match ($action) {
                'price_rule', 'delivery_zone', 'delivery_slot', 'toggle_option' => $this->option($tenant, $action, $data),
                'purchase_document' => app(Purchasing::class)->execute($tenant, $action, $data),
                'reopen_cash' => $this->reopenCash($tenant, $data, $commerce),
                'supplier', 'purchase', 'purchase_confirm', 'purchase_close', 'purchase_receive', 'purchase_reverse' => app(Purchasing::class)->execute($tenant, $action, $data),
                'warehouse' => $this->warehouse($tenant, $data, $commerce),
                'receipt' => $commerce->receive($tenant, $data),
                'transfer' => $commerce->transfer($tenant, $data),
                'receive_transfer' => $commerce->receiveTransfer($tenant, $data),
                'stock_adjust' => $this->adjust($tenant, $data, $commerce),
                'stock_count' => $commerce->countStock($tenant, $data),
                'expense' => $this->expense($tenant, $data, $commerce),
                'customer' => $this->customer($tenant, $data, $request, $commerce),
                'customer_credit' => $this->credit($tenant, $data, $commerce),
                'coupon' => $this->coupon($tenant, $data),
                'open_cash' => $this->openCash($tenant, $data, $request, $commerce),
                'close_cash' => $this->closeCash($tenant, $data, $commerce),
                'cash_movement' => $this->cashMovement($tenant, $data, $commerce),
                'pos_sale' => $commerce->createOrder($tenant, $data, true),
                'payment' => $commerce->pay($tenant, $data, $data['method'] === 'cash'),
                'verify_payment' => $commerce->verifyPayment($tenant, $data['payment_id'], $data['accept']),
                'confirm' => $commerce->confirm($tenant, $data['order_id']),
                'cancel' => $commerce->cancel($tenant, $data['order_id'], $data['reason']),
                'delivery' => $this->deliver($tenant, $data, $commerce),
                'return' => $commerce->returnItems($tenant, $data),
                'refund' => $commerce->refund($tenant, $data),
                'settings' => $this->settings($tenant, $data),
                'retail_settings' => $this->retailSettings($tenant, $data),
                'restore_settings' => $this->restoreSettings($tenant, $data['version_id'], $commerce),
            };
        });

        return back()->with('operation_result', $result)->with('success', 'Operación guardada correctamente.');
    }

    /** @return array<string, mixed> */
    public static function orderRules(): array
    {
        return [
            'warehouse_id' => 'required|integer',
            'customer_id' => 'nullable|integer',
            'customer_name' => 'required|string|max:160',
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:254',
            'address' => 'nullable|string|max:1000',
            'delivery_method' => ['required', Rule::in(['pickup', 'delivery', 'courier', 'shipping'])],
            'coupon' => 'nullable|string|max:40',
            'cash_session_id' => 'nullable|integer',
            'delivery_zone_id' => 'nullable|integer',
            'delivery_slot_id' => 'nullable|integer',
            'cash_minor' => 'nullable|integer|min:0|max:999999999',
            'cash_received_minor' => 'nullable|integer|min:0|max:999999999',
            'payments' => 'sometimes|array|max:10',
            'payments.*.method' => ['required', Rule::in(PaymentMethods::digital())],
            'digital_verified' => 'sometimes|boolean',
            'payments.*.amount_minor' => 'required|integer|min:1|max:999999999',
            'payments.*.reference' => 'required|string|max:120',
            'items' => 'required|array|min:1|max:100',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1|max:'.(config('business.retail_only') ? '1000000000' : '10000'),
            'document_type' => ['nullable', Rule::in(['ticket', 'boleta', 'factura'])],
            'document_series' => 'nullable|string|max:10',
            'customer_document_type' => ['nullable', Rule::in(['dni', 'ruc', 'ce', 'pasaporte', 'otro'])],
            'customer_document_number' => 'nullable|string|max:20',
            'customer_legal_name' => 'nullable|string|max:200',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function retailSettings(int $tenant, array $data): array
    {
        abort_unless(config('business.retail_only'), 404);
        $settings = json_decode(DB::table('tenants')->where('id', $tenant)->lockForUpdate()->value('settings'), true) ?: [];
        DB::table('tenants')->where('id', $tenant)->update(['name' => $data['legal_name'], 'settings' => json_encode([...$settings, ...$data], JSON_THROW_ON_ERROR)]);

        return ['id' => $tenant];
    }

    /** @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function adjust(int $tenant, array $data, Commerce $commerce): array
    {
        $p = $commerce->position($tenant, $data['warehouse_id'], $data['product_id']);
        if ($data['mode'] === 'unblock' && $p->blocked < $data['quantity']) {
            $commerce->fail('No hay suficientes unidades bloqueadas.');
        }
        $commerce->move($tenant, $data['warehouse_id'], $data['product_id'], 0, 0, $data['mode'] === 'unblock' ? -$data['quantity'] : $data['quantity'], 0, $data['mode'], $data['reason']);

        return ['id' => $data['product_id']];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function warehouse(int $tenant, array $data, Commerce $commerce): array
    {
        if (DB::table('warehouses')->where('tenant_id', $tenant)->count() >= app(BusinessLimits::class)->limit($tenant, 'warehouse')) {
            $commerce->fail('Se alcanzó el límite de almacenes del plan.');
        }
        if (DB::table('warehouses')->where('tenant_id', $tenant)->where('name', $data['name'])->exists()) {
            $commerce->fail('El almacén ya existe.');
        }

        return ['id' => DB::table('warehouses')->insertGetId(['tenant_id' => $tenant, ...$data])];
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function customer(int $tenant, array $data, Request $request, Commerce $commerce): array
    {
        $data['credit_limit_minor'] ??= 0;
        $data['credit_days'] ??= 30;
        if ($request->attributes->get('membership')->role !== 'owner' && $data['credit_limit_minor'] > 0) {
            abort(403);
        }
        $id = DB::table('customers')->insertGetId(['tenant_id' => $tenant, ...array_map(fn ($v) => $v ?? '', $data)]);

        return ['id' => $id];
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function credit(int $tenant, array $data, Commerce $commerce): array
    {
        $customer = DB::table('customers')->where('tenant_id', $tenant)->where('id', $data['customer_id'])->first();
        abort_unless($customer !== null, 404);
        DB::table('customers')->where('tenant_id', $tenant)->where('id', $customer->id)->update(['credit_limit_minor' => $data['credit_limit_minor'], 'credit_days' => $data['credit_days']]);
        $commerce->audit($tenant, 'credit_policy_changed', $customer->id.':'.$customer->credit_limit_minor.'=>'.$data['credit_limit_minor'].':days='.$data['credit_days']);

        return ['id' => $customer->id];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function option(int $tenant, string $action, array $data): array
    {
        if ($action === 'toggle_option') {
            $query = DB::table($data['kind'])->where('tenant_id', $tenant)->where('id', $data['id']);
            abort_unless((clone $query)->exists(), 404);
            $query->update(['enabled' => $data['enabled']]);

            return ['id' => $data['id']];
        }
        if (! empty($data['product_id'])) {
            abort_unless(DB::table('products')->where('tenant_id', $tenant)->where('id', $data['product_id'])->exists(), 404);
        }
        foreach (['starts_at', 'ends_at'] as $field) {
            if (isset($data[$field])) {
                $data[$field] = Carbon::parse($data[$field], 'America/Lima')->utc();
            }
        }
        if ($action === 'delivery_zone') {
            $data['address'] ??= '';
        }
        $table = match ($action) {
            'price_rule' => 'price_rules', 'delivery_zone' => 'delivery_zones', default => 'delivery_slots'
        };

        return ['id' => DB::table($table)->insertGetId(['tenant_id' => $tenant, ...$data])];
    }

    /** @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function coupon(int $tenant, array $data): array
    {
        if (! empty($data['product_id'])) {
            abort_unless(DB::table('products')->where('tenant_id', $tenant)->where('id', $data['product_id'])->exists(), 404);
        }
        $data['code'] = strtoupper($data['code']);
        if (DB::table('coupons')->where('tenant_id', $tenant)->where('code', $data['code'])->exists()) {
            app(Commerce::class)->fail('El código del cupón ya existe.');
        }
        $data['starts_at'] = Carbon::parse($data['starts_at'], 'America/Lima')->utc();
        $data['ends_at'] = Carbon::parse($data['ends_at'], 'America/Lima')->utc();

        return ['id' => DB::table('coupons')->insertGetId(['tenant_id' => $tenant, ...$data])];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function openCash(int $tenant, array $data, Request $request, Commerce $commerce): array
    {
        $terminal = app(RetailTerminal::class)->number();
        if ($terminal !== null) {
            app(RetailTerminal::class)->available($tenant, (int) $data['warehouse_id'], $terminal);
            $data['terminal_number'] = $terminal;
        }
        app(WarehouseAccess::class)->check($tenant, (int) $data['warehouse_id']);
        if (DB::table('cash_sessions')->where('tenant_id', $tenant)->where('user_id', $request->user()->id)->whereNull('closed_at')->exists()) {
            $commerce->fail('Ya tienes una caja abierta.');
        }

        return ['id' => DB::table('cash_sessions')->insertGetId(['tenant_id' => $tenant, 'user_id' => $request->user()->id, ...$data])];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function closeCash(int $tenant, array $data, Commerce $commerce): array
    {
        $cash = $commerce->cashSession($tenant, $data['cash_session_id']);
        if (DB::table('offline_devices')->where('tenant_id', $tenant)->where('cash_session_id', $cash->id)->whereNull('reconciled_at')->exists()) {
            $commerce->fail('Concilia los dispositivos offline de esta caja antes de cerrarla.');
        }
        DB::table('cash_sessions')->where('tenant_id', $tenant)->where('id', $cash->id)->update(['counted_minor' => $data['counted_minor'], 'closed_at' => now()]);

        return ['id' => $cash->id];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function reopenCash(int $tenant, array $data, Commerce $commerce): array
    {
        $cash = DB::table('cash_sessions')->where('tenant_id', $tenant)->where('id', $data['cash_session_id'])->lockForUpdate()->first();
        abort_unless($cash !== null, 404);
        if ($cash->closed_at === null) {
            $commerce->fail('La caja ya está abierta.');
        }
        if (config('desktop.installed') && $cash->terminal_number !== null) {
            app(RetailTerminal::class)->available($tenant, (int) $cash->warehouse_id, (int) $cash->terminal_number);
        }
        if (DB::table('cash_sessions')->where('tenant_id', $tenant)->where('user_id', $cash->user_id)->whereNull('closed_at')->exists()) {
            $commerce->fail('Ese usuario ya tiene otra caja abierta.');
        }
        DB::table('cash_reopenings')->insert(['tenant_id' => $tenant, 'cash_session_id' => $cash->id, 'actor_id' => auth()->id(), 'reason' => $data['reason'], 'previous_closed_at' => $cash->closed_at, 'previous_counted_minor' => $cash->counted_minor]);
        DB::table('cash_sessions')->where('tenant_id', $tenant)->where('id', $cash->id)->update(['closed_at' => null, 'counted_minor' => null]);

        return ['id' => $cash->id];
    }

    /** @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function cashMovement(int $tenant, array $data, Commerce $commerce): array
    {
        $commerce->cashSession($tenant, $data['cash_session_id']);

        return ['id' => DB::table('cash_entries')->insertGetId(['tenant_id' => $tenant, ...$data])];
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function expense(int $tenant, array $data, Commerce $commerce): array
    {
        if (! empty($data['cash_session_id'])) {
            $commerce->cashSession($tenant, $data['cash_session_id']);
            DB::table('cash_entries')->insert(['tenant_id' => $tenant, 'cash_session_id' => $data['cash_session_id'], 'amount_minor' => -$commerce->integer($data['amount_minor']), 'reason' => 'Gasto: '.$data['reason']]);
        } else {
            $data['cash_session_id'] = null;
        }

        return ['id' => DB::table('expenses')->insertGetId(['tenant_id' => $tenant, 'actor_id' => auth()->id(), ...$data])];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function deliver(int $tenant, array $data, Commerce $commerce): array
    {
        $order = $commerce->order($tenant, $data['order_id']);
        if ($order->status !== 'confirmed') {
            $commerce->fail('Primero confirma la venta.');
        }
        $transitions = ['pending' => 'preparing', 'preparing' => 'ready', 'ready' => 'delivered'];
        if (($transitions[$order->delivery_status] ?? null) !== $data['status']) {
            $commerce->fail('La transición de entrega no es válida.');
        }
        $status = $data['status'] ?? null;
        $copy = match ($status) {
            'preparing' => ['Pedido en preparación', 'La tienda está preparando los productos de tu pedido.'],
            'ready' => ['Pedido listo', $order->delivery_method === 'pickup' ? 'Tu pedido ya está listo para recoger.' : 'Tu pedido está listo para iniciar la entrega.'],
            'delivered' => ['Pedido entregado', 'La tienda marcó el pedido como entregado.'],
            default => $commerce->fail('El estado de entrega no es válido.'),
        };
        DB::table('orders')->where('tenant_id', $tenant)->where('id', $order->id)->update(['delivery_status' => $status]);
        $commerce->recordOrderEvent($tenant, $order->id, 'delivery_'.$status, $status, $copy[0], $copy[1]);

        return ['id' => $order->id];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function settings(int $tenant, array $data): array
    {
        $publish = $data['publication'] === 'publish';
        unset($data['publication']);
        $current = json_decode((string) DB::table('tenants')->where('id', $tenant)->value('settings'), true) ?: [];
        $json = json_encode([...$current, ...$data], JSON_THROW_ON_ERROR);
        $version = DB::table('storefront_versions')->insertGetId(['tenant_id' => $tenant, 'actor_id' => auth()->id(), 'settings' => $json, 'published_at' => $publish ? now() : null]);
        if ($publish) {
            DB::table('tenants')->where('id', $tenant)->update(['settings' => $json]);
        }

        return ['id' => $version];
    }

    /** @return array<string, mixed> */
    private function restoreSettings(int $tenant, int $versionId, Commerce $commerce): array
    {
        $version = DB::table('storefront_versions')->where('tenant_id', $tenant)->where('id', $versionId)->first();
        abort_unless($version !== null, 404);

        return $this->settings($tenant, [...json_decode($version->settings, true), 'publication' => 'publish']);
    }

    public function detail(Request $request, string $slug, string $orderId, Commerce $commerce): Response
    {
        $this->allowed($request, 'pedidos');
        $tenant = $request->attributes->get('tenant');
        $order = $commerce->order($tenant->id, $orderId);
        unset($order->tracking_hash);

        return Inertia::render('Order', ['tenant' => ['name' => $tenant->name, 'slug' => $slug], 'receiptCompany' => array_intersect_key(json_decode($tenant->settings, true) ?: [], array_flip(['legal_name', 'ruc', 'address', 'phone', 'receipt_footer'])), 'order' => $order, 'lines' => DB::table('order_lines')->where('tenant_id', $tenant->id)->where('order_id', $orderId)->get(), 'payments' => DB::table('payments')->where('tenant_id', $tenant->id)->where('order_id', $orderId)->get(['id', 'amount_minor', 'method', 'status', 'reference', 'created_at']), 'events' => DB::table('order_events')->where('tenant_id', $tenant->id)->where('order_id', $orderId)->orderBy('created_at')->orderBy('id')->get(['id', 'kind', 'status', 'title', 'message', 'created_at']), 'paid' => $commerce->paid($tenant->id, $orderId), 'refunds' => DB::table('refunds')->where('tenant_id', $tenant->id)->where('order_id', $orderId)->get(), 'managing' => true, 'role' => $request->attributes->get('membership')->role, 'cashSessions' => DB::table('cash_sessions')->where('tenant_id', $tenant->id)->where('user_id', $request->user()->id)->whereNull('closed_at')->get(), 'whatsapp' => null]);
    }
}
