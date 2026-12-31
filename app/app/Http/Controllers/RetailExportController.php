<?php

namespace App\Http\Controllers;

use App\Services\Commerce;
use App\Services\RetailExcel;
use App\Services\WarehouseAccess;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RetailExportController extends Controller
{
    public function __invoke(Request $request, string $slug, string $scope, RetailExcel $excel): BinaryFileResponse
    {
        abort_unless(config('business.retail_only') && in_array($scope, ['todo', 'analisis', ...RetailExcel::SCOPES], true), 404);
        $role = $request->attributes->get('membership')->role;
        $permitted = match ($role) {
            'owner' => true,
            'warehouse' => in_array($scope, ['almacenes', 'inventario', 'recepciones', 'traslados', 'lotes', 'kardex'], true),
            'cashier' => in_array($scope, ['ventas', 'detalle_ventas', 'pagos', 'caja', 'movimientos_caja'], true),
            'catalog' => $scope === 'productos', default => false,
        };
        abort_unless($permitted, 403);
        $tenant = (int) $request->attributes->get('tenant')->id;
        $period = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''), 'warehouse' => 'nullable|integer|min:1']);
        $warehouses = app(WarehouseAccess::class)->ids($tenant);
        if (! empty($period['warehouse'])) {
            app(WarehouseAccess::class)->check($tenant, (int) $period['warehouse']);
        }
        $file = $excel->write($tenant, $scope, $warehouses, $role === 'cashier' ? (int) $request->user()->id : null, $period['from'] ?? null, $period['to'] ?? null, ! empty($period['warehouse']) ? (int) $period['warehouse'] : null);
        app(Commerce::class)->audit($tenant, 'retail_excel_'.$scope);

        return response()->download($file, 'SAS-SAN-'.$scope.'-'.now()->format('Ymd-His').'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'X-Content-Type-Options' => 'nosniff'])->deleteFileAfterSend();
    }
}
