<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class RetailTerminal
{
    public function number(): ?int
    {
        if (! config('desktop.installed')) {
            return null;
        }
        $value = request()->header('X-SAS-Terminal');
        abort_unless(is_string($value) && in_array($value, ['1', '2', '3'], true), 422, 'Abre la aplicación con Caja 1, 2 o 3 configurada.');

        return (int) $value;
    }

    public function available(int $tenant, int $warehouse, int $terminal): void
    {
        if (DB::table('cash_sessions')->where('tenant_id', $tenant)->where('warehouse_id', $warehouse)->where('terminal_number', $terminal)->whereNull('closed_at')->exists()) {
            app(Commerce::class)->fail('Esta caja física ya tiene un turno abierto. Cierra o concilia ese turno antes de abrir otro.');
        }
    }
}
