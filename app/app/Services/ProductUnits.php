<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductUnits
{
    public const UNITS = ['un', 'kg', 'l', 'm', 'caja', 'paquete', 'docena'];

    public static function scale(string $unit): int
    {
        return in_array($unit, ['kg', 'l', 'm'], true) ? 1000 : 1;
    }

    public static function amount(int $priceMinor, int $quantity, int $scale): int
    {
        return intdiv($priceMinor * $quantity + intdiv($scale, 2), $scale);
    }

    public static function quantity(int $quantity, int $scale = 1): string
    {
        if ($scale === 1) {
            return (string) $quantity;
        }
        $sign = $quantity < 0 ? '-' : '';
        $absolute = abs($quantity);

        return $sign.intdiv($absolute, $scale).'.'.str_pad((string) ($absolute % $scale), 3, '0', STR_PAD_LEFT);
    }

    /** @return array{measure_unit:string,measure_scale:int} */
    public function metadata(int $tenant, int $product): array
    {
        $row = DB::table('products')->where('tenant_id', $tenant)->where('id', $product)->first();
        abort_unless($row !== null, 404);

        return ['measure_unit' => $row->measure_unit ?? 'un', 'measure_scale' => (int) ($row->measure_scale ?? 1)];
    }

    /** @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function productData(int $tenant, array $data, ?int $product = null): array
    {
        if (! config('business.retail_only')) {
            unset($data['measure_unit'], $data['measure_scale'], $data['presentation']);

            return $data;
        }
        if (array_key_exists('presentation', $data)) {
            $data['presentation'] ??= '';
        }
        if (! isset($data['measure_unit'])) {
            return $data;
        }

        $data['measure_scale'] = self::scale($data['measure_unit']);
        if ($product !== null) {
            $old = $this->metadata($tenant, $product);
            if ($old['measure_unit'] !== $data['measure_unit'] && (DB::table('stock_movements')->where('tenant_id', $tenant)->where('product_id', $product)->exists()
                || DB::table('order_lines')->where('tenant_id', $tenant)->where('product_id', $product)->exists()
                || DB::table('purchases')->where('tenant_id', $tenant)->where('product_id', $product)->exists())) {
                throw ValidationException::withMessages(['measure_unit' => 'No cambies la unidad de un producto con historial. Registra otra presentación con su propio código.']);
            }
        }

        return $data;
    }
}
