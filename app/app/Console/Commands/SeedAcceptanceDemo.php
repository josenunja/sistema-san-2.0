<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Commerce;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class SeedAcceptanceDemo extends Command
{
    protected $signature = 'testing:demo {output}';

    protected $description = 'Create synthetic acceptance fixtures only in sas_san_test; random credentials written to a private local file';

    public function handle(Commerce $commerce): int
    {
        if (! app()->environment('testing') || DB::connection()->getDatabaseName() !== 'sas_san_test') {
            $this->error('Isolated testing database required.');

            return self::FAILURE;
        }
        $role = DB::selectOne('SELECT current_database() AS database, current_user AS role, rolsuper, rolbypassrls FROM pg_roles WHERE rolname=current_user');
        if ($role->database !== 'sas_san_test' || $role->role !== 'sas_runtime' || $role->rolsuper || $role->rolbypassrls
            || ! in_array(config('mail.default'), ['log', 'array'], true)) {
            $this->error('Acceptance requires restricted sas_runtime and mail log/array.');

            return self::FAILURE;
        }
        $output = $this->argument('output');
        if (! is_string($output) || is_link($output)) {
            return self::FAILURE;
        }
        $directory = realpath(dirname($output));
        if ($directory === false || str_starts_with(strtolower($directory.DIRECTORY_SEPARATOR), strtolower(public_path().DIRECTORY_SEPARATOR))) {
            $this->error('Acceptance credentials require an existing private output directory.');

            return self::FAILURE;
        }
        $suffix = Str::lower(Str::random(8));
        $adminPassword = Str::random(32);
        $superAdminPassword = Str::random(32);
        $adminTotp = (new Google2FA)->generateSecretKey();
        $superAdminTotp = (new Google2FA)->generateSecretKey();
        $result = DB::transaction(function () use ($suffix, $adminPassword, $superAdminPassword, $adminTotp, $superAdminTotp, $commerce) {
            DB::table('tenants')
                ->where(fn ($query) => $query->where('slug', 'like', 'demo-%')->orWhere('slug', 'like', 'race-%'))
                ->update(['active' => false]);
            $admin = User::create(['name' => 'Administrador de tienda · Demostración', 'email' => 'admin-'.$suffix.'@example.test', 'password' => Hash::make($adminPassword)]);
            $admin->forceFill(['email_verified_at' => now(), 'two_factor_secret' => encrypt($adminTotp), 'two_factor_confirmed_at' => now(), 'platform_owner' => false])->save();
            $superAdmin = User::create(['name' => 'Superadministrador · Demostración', 'email' => 'superadmin-'.$suffix.'@example.test', 'password' => Hash::make($superAdminPassword)]);
            $superAdmin->forceFill(['email_verified_at' => now(), 'two_factor_secret' => encrypt($superAdminTotp), 'two_factor_confirmed_at' => now(), 'platform_owner' => true])->save();
            Auth::login($admin);
            $companies = [];
            foreach (['moda' => 'Moda Norte · Demostración', 'calzado' => 'Atelier Paso · Demostración'] as $slug => $name) {
                $settings = [
                    'store_name' => $name,
                    'tagline' => 'Tienda de pruebas con datos sintéticos. Sin cuentas de pago reales.',
                    'description' => 'Identidad visual de demostración para revisar el catálogo sin utilizar información comercial real.',
                    'theme' => $slug === 'moda' ? 'rosa' : 'arena',
                    'storefront_theme' => $slug === 'moda' ? 'feminine' : 'footwear',
                    'primary_color' => $slug === 'moda' ? '#8f3158' : '#3f3024',
                    'accent_color' => $slug === 'moda' ? '#f4bfd3' : '#d9b77e',
                    'section_order' => $slug === 'moda'
                        ? ['women', 'promotions', 'trends', 'all', 'men', 'kids']
                        : ['all', 'promotions', 'trends', 'men', 'women', 'kids'],
                    'business_hours' => collect(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'])
                        ->map(fn (string $day) => ['day' => $day, 'open' => '10:00', 'close' => '20:00', 'closed' => $day === 'sunday'])
                        ->all(),
                    'delivery_methods' => ['pickup', 'delivery', 'courier', 'shipping'],
                    'delivery_minor' => 800,
                    'courier_minor' => 1200,
                    'shipping_minor' => 1890,
                    'featured_coupon_code' => 'DEMO10',
                    'location' => 'Local sintético · Lima',
                    'contact_email' => 'demostracion@example.test',
                    'onboarding_completed_at' => now()->toIso8601String(),
                    'yape_instructions' => 'DEMOSTRACIÓN: no realizar pagos reales.',
                    'bcp_instructions' => 'DEMOSTRACIÓN: no realizar pagos reales.',
                ];
                $id = DB::table('tenants')->insertGetId(['name' => $name, 'slug' => 'demo-'.$slug.'-'.$suffix, 'plan' => 'negocio', 'settings' => json_encode($settings)]);
                DB::table('memberships')->insert(['tenant_id' => $id, 'user_id' => $admin->id, 'role' => 'owner']);
                DB::select("select set_config('app.tenant_id', ?, true)", [(string) $id]);
                DB::table('coupons')->insert([
                    'tenant_id' => $id,
                    'code' => 'DEMO10',
                    'percent' => 10,
                    'minimum_minor' => 3000,
                    'usage_limit' => 100,
                    'starts_at' => now()->subDay(),
                    'ends_at' => now()->addMonth(),
                    'channel' => 'web',
                ]);
                $warehouse = DB::table('warehouses')->insertGetId(['tenant_id' => $id, 'name' => 'Almacén principal', 'branch' => 'Local de pruebas']);
                if ($slug === 'moda') {
                    DB::table('warehouses')->insert(['tenant_id' => $id, 'name' => 'Almacén auxiliar', 'branch' => 'Local de pruebas']);
                }
                $fashionVariants = [
                    ['label' => 'Azul M', 'size' => 'M', 'color' => 'Azul'],
                    ['label' => 'Azul L', 'size' => 'L', 'color' => 'Azul'],
                    ['label' => 'Negro M', 'size' => 'M', 'color' => 'Negro'],
                    ['label' => 'Negro L', 'size' => 'L', 'color' => 'Negro'],
                    ['label' => 'Blanco M', 'size' => 'M', 'color' => 'Blanco'],
                    ['label' => 'Blanco L', 'size' => 'L', 'color' => 'Blanco'],
                ];
                $footwearVariants = [
                    ['label' => 'Oxford', 'size' => '39', 'color' => 'Café'],
                    ['label' => 'Mocasín', 'size' => '40', 'color' => 'Avellana'],
                    ['label' => 'Botín', 'size' => '41', 'color' => 'Negro'],
                    ['label' => 'Derby', 'size' => '42', 'color' => 'Cognac'],
                    ['label' => 'Sneaker', 'size' => '40', 'color' => 'Blanco'],
                    ['label' => 'Loafer', 'size' => '41', 'color' => 'Borgoña'],
                ];
                foreach (range(1, 6) as $index) {
                    $variant = ($slug === 'moda' ? $fashionVariants : $footwearVariants)[$index - 1];
                    $price = $slug === 'moda' ? 3500 : 28900;
                    $product = DB::table('products')->insertGetId(['tenant_id' => $id, 'sku' => strtoupper($slug).'-'.$index, 'name' => ($slug === 'moda' ? 'Polo algodón · ' : 'Calzado editorial · ').$variant['label'], 'variant_group' => $slug === 'moda' ? 'Polo algodón' : 'Colección Atelier', 'size' => $variant['size'], 'color' => $variant['color'], 'description' => 'Producto sintético para verificar el recorrido de compra. No corresponde a una oferta comercial real.', 'category' => $slug === 'moda' ? 'Polos' : 'Calzado', 'audience' => $slug === 'moda' ? ($index <= 3 ? 'women' : 'men') : 'unisex', 'trending' => $index === 3 || $index === 5, 'price_minor' => $price, 'compare_at_minor' => $index % 2 === 0 ? $price + ($slug === 'moda' ? 1400 : 6000) : null, 'published' => true]);
                    $commerce->run($id, (string) Str::uuid(), 'demo_receipt', [], fn () => $commerce->receive($id, ['warehouse_id' => $warehouse, 'product_id' => $product, 'quantity' => 20, 'unit_cost_minor' => $slug === 'moda' ? 1800 : 15000, 'supplier' => 'Proveedor sintético', 'reference' => 'DEMO-'.$index]));
                }
                DB::table('customers')->insert(['tenant_id' => $id, 'name' => 'Cliente de demostración', 'phone' => '000000000', 'credit_limit_minor' => 50000]);
                $companies[$slug] = ['id' => $id, 'slug' => 'demo-'.$slug.'-'.$suffix];
            }

            $newPassword = Str::random(36);
            $newOwner = User::create(['name' => 'Propietario nuevo sintético', 'email' => 'new-owner-'.$suffix.'@example.test', 'password' => Hash::make($newPassword)]);
            $newOwner->forceFill(['email_verified_at' => now()])->save();
            DB::table('memberships')->insert(['tenant_id' => $companies['moda']['id'], 'user_id' => $newOwner->id, 'role' => 'owner']);

            $roles = $this->roleFixtures($companies, $suffix);

            return [
                'accounts' => [
                    'newOwner' => ['email' => $newOwner->email, 'password' => $newPassword],
                    'admin' => ['id' => $admin->id, 'name' => $admin->name, 'email' => $admin->email, 'password' => $adminPassword, 'totp' => $adminTotp, 'role' => 'store_owner'],
                    'superadmin' => ['id' => $superAdmin->id, 'name' => $superAdmin->name, 'email' => $superAdmin->email, 'password' => $superAdminPassword, 'totp' => $superAdminTotp, 'role' => 'platform_owner'],
                    ...$roles['accounts'],
                ],
                'companies' => $companies,
                'fixtures' => $roles['fixtures'],
            ];
        });
        file_put_contents($output, json_encode($result, JSON_THROW_ON_ERROR));
        $this->info('Synthetic fixtures created in sas_san_test. Credentials were not printed.');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, array{id: int, slug: string}>  $companies
     * @return array{accounts: array<string, array<string, mixed>>, fixtures: array<string, mixed>}
     */
    private function roleFixtures(array $companies, string $suffix): array
    {
        $tenant = $companies['moda']['id'];
        DB::select("select set_config('app.tenant_id', ?, true)", [(string) $tenant]);
        $warehouse = (int) DB::table('warehouses')->where('tenant_id', $tenant)->orderBy('id')->value('id');
        $product = (int) DB::table('products')->where('tenant_id', $tenant)->orderBy('id')->value('id');
        $accounts = [];
        $buyers = [];
        $names = ['cashier' => 'Caja de demostración', 'secondCashier' => 'Segunda caja de demostración', 'warehouse' => 'Almacén de demostración', 'catalog' => 'Catálogo de demostración', 'buyer' => 'Cliente online de demostración', 'otherBuyer' => 'Otro cliente de demostración'];
        foreach (['cashier', 'secondCashier', 'warehouse', 'catalog', 'buyer', 'otherBuyer'] as $role) {
            $password = Str::random(36);
            $user = User::create(['name' => $names[$role], 'email' => strtolower($role).'-'.$suffix.'@example.test', 'password' => Hash::make($password)]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $account = ['id' => $user->id, 'email' => $user->email, 'password' => $password];
            if (! in_array($role, ['buyer', 'otherBuyer'], true)) {
                $secret = (new Google2FA)->generateSecretKey();
                $user->forceFill(['two_factor_secret' => encrypt($secret), 'two_factor_confirmed_at' => now()])->save();
                DB::table('memberships')->insert(['tenant_id' => $tenant, 'user_id' => $user->id, 'role' => $role === 'secondCashier' ? 'cashier' : $role, 'warehouse_ids' => in_array($role, ['cashier', 'secondCashier', 'warehouse'], true) ? json_encode([$warehouse]) : null]);
                $account['totp'] = $secret;
            } else {
                $buyers[$role] = DB::table('customers')->insertGetId(['tenant_id' => $tenant, 'user_id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'phone' => '000000000']);
            }
            $accounts[$role] = $account;
        }
        $history = [];
        foreach (range(1, 26) as $index) {
            $id = (string) Str::uuid();
            DB::table('orders')->insert(['id' => $id, 'tenant_id' => $tenant, 'warehouse_id' => $warehouse, 'customer_id' => $buyers['buyer'], 'channel' => 'web', 'status' => 'cancelled', 'delivery_method' => 'pickup', 'customer_name' => 'Historial sintético '.$index, 'phone' => '000000000', 'subtotal_minor' => 3500, 'discount_minor' => 0, 'delivery_minor' => 0, 'total_minor' => 3500, 'tracking_hash' => hash('sha256', Str::random(64)), 'created_at' => now()->subDays($index), 'expires_at' => now()->subDays($index)->addMinutes(30)]);
            $history[] = $id;
        }
        $accounts['registerBuyer'] = ['email' => 'register-'.$suffix.'@example.test', 'password' => Str::random(36)];

        return ['accounts' => $accounts, 'fixtures' => ['warehouse_id' => $warehouse, 'product_id' => $product, 'buyer_customer_id' => $buyers['buyer'], 'other_buyer_customer_id' => $buyers['otherBuyer'], 'buyer_history' => $history]];
    }
}
