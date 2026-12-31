<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class PaymentMethods
{
    /** @return list<string> */
    public static function digital(): array
    {
        return config('business.retail_only') ? ['yape', 'plin', 'card', 'transfer', 'bcp', 'voucher'] : ['yape', 'bcp'];
    }

    /** @return list<string> */
    public static function all(): array
    {
        return ['cash', ...self::digital()];
    }

    public static function enabled(int $tenant, string $method): bool
    {
        if (! config('business.retail_only')) {
            return true;
        }
        $settings = json_decode(DB::table('tenants')->where('id', $tenant)->value('settings'), true) ?: [];

        return in_array($method, $settings['retail_payment_methods'] ?? self::all(), true);
    }
}
