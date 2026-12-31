<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Commerce;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoleAcceptanceTest extends TestCase
{
    use DatabaseTransactions;

    private int $tenant;

    private string $slug;

    private int $warehouse;

    private int $restrictedWarehouse;

    private int $product;

    private int $customer;

    private int $physical;

    /** @var array<string, User> */
    private array $users;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->slug = 'roles-'.Str::lower(Str::random(10));
        $this->tenant = DB::table('tenants')->insertGetId(['name' => 'Aceptación de perfiles', 'slug' => $this->slug]);
        $this->context();
        $this->warehouse = DB::table('warehouses')->insertGetId(['tenant_id' => $this->tenant, 'name' => 'Caja autorizada', 'branch' => 'Local']);
        $this->restrictedWarehouse = DB::table('warehouses')->insertGetId(['tenant_id' => $this->tenant, 'name' => 'Almacén restringido', 'branch' => 'Otro']);
        foreach (['owner', 'cashier', 'second_cashier', 'warehouse', 'catalog', 'buyer', 'other_buyer', 'platform'] as $role) {
            $user = User::factory()->create();
            $buyer = in_array($role, ['buyer', 'other_buyer'], true);
            $user->forceFill(['platform_owner' => $role === 'platform', 'two_factor_secret' => $buyer ? null : encrypt('SYNTHETIC-ROLE'), 'two_factor_confirmed_at' => $buyer ? null : now()])->save();
            $this->users[$role] = $user;
            if (! in_array($role, ['buyer', 'other_buyer', 'platform'], true)) {
                DB::table('memberships')->insert(['tenant_id' => $this->tenant, 'user_id' => $user->id, 'role' => $role === 'second_cashier' ? 'cashier' : $role, 'warehouse_ids' => in_array($role, ['cashier', 'second_cashier', 'warehouse'], true) ? json_encode([$this->warehouse]) : null]);
            }
        }
        $this->product = DB::table('products')->insertGetId(['tenant_id' => $this->tenant, 'sku' => 'ROLE-ITEM', 'name' => 'Artículo de prueba', 'price_minor' => 1250, 'published' => true]);
        $this->actingAs($this->users['owner']);
        app(Commerce::class)->run($this->tenant, (string) Str::uuid(), 'role_receipt', [], fn () => app(Commerce::class)->receive($this->tenant, ['warehouse_id' => $this->warehouse, 'product_id' => $this->product, 'quantity' => 50, 'unit_cost_minor' => 700, 'supplier' => 'Proveedor sintético', 'reference' => 'ROLES']));
        $this->customer = DB::table('customers')->insertGetId(['tenant_id' => $this->tenant, 'user_id' => $this->users['buyer']->id, 'name' => 'Comprador online', 'phone' => '000000001', 'email' => $this->users['buyer']->email, 'credit_limit_minor' => 5000]);
        $this->physical = DB::table('customers')->insertGetId(['tenant_id' => $this->tenant, 'name' => 'Cliente presencial', 'phone' => '000000002', 'email' => 'walkin@example.test']);
        $this->withSession(['auth.password_confirmed_at' => time()]);
    }

    private function context(): void
    {
        DB::select("select set_config('app.tenant_id', ?, true)", [(string) $this->tenant]);
    }

    /** @param array<string, mixed> $data */
    private function operation(string $action, array $data = []): TestResponse
    {
        return $this->postJson('/gestion/'.$this->slug.'/operacion', ['action' => $action, 'key' => (string) Str::uuid(), ...$data]);
    }

    /** @return array<string, mixed> */
    private function orderData(): array
    {
        return ['warehouse_id' => $this->warehouse, 'customer_name' => 'Compra de prueba', 'phone' => '000000000', 'delivery_method' => 'pickup', 'items' => [['product_id' => $this->product, 'quantity' => 1]]];
    }

    private function openCash(string $role = 'cashier'): int
    {
        $this->actingAs($this->users[$role]);
        $this->operation('open_cash', ['warehouse_id' => $this->warehouse, 'opening_minor' => 10000])->assertRedirect()->assertSessionHasNoErrors();
        $this->context();

        return (int) DB::table('cash_sessions')->where('tenant_id', $this->tenant)->where('user_id', $this->users[$role]->id)->whereNull('closed_at')->value('id');
    }

    public function test_every_management_section_and_special_entry_matches_each_role(): void
    {
        $sections = ['resumen', 'inventario', 'compras', 'pedidos', 'pos', 'caja', 'clientes', 'promociones', 'configuracion', 'auditoria'];
        foreach (['owner', 'cashier', 'warehouse', 'catalog', 'buyer', 'platform'] as $role) {
            $allowed = match ($role) {
                'owner' => $sections,
                'cashier' => ['pedidos', 'pos', 'caja', 'clientes'],
                'warehouse' => ['inventario'],
                default => [],
            };
            $this->actingAs($this->users[$role]);
            foreach ($sections as $section) {
                $this->get('/gestion/'.$this->slug.'/operacion/'.$section)->assertStatus(in_array($section, $allowed, true) ? 200 : 403);
            }
            $this->get('/gestion/'.$this->slug)->assertStatus(in_array($role, ['owner', 'catalog'], true) ? 200 : 403);
            $this->get('/gestion/'.$this->slug.'/configurar')->assertStatus($role === 'owner' ? 200 : 403);
            $this->get('/gestion/'.$this->slug.'/offline')->assertStatus(in_array($role, ['owner', 'cashier'], true) ? 200 : 403);
            $this->get('/plataforma')->assertStatus($role === 'platform' ? 200 : 403);
        }
    }

    public function test_every_operation_rejects_unauthorized_roles_before_validating_or_writing(): void
    {
        $actions = ['price_rule', 'delivery_zone', 'delivery_slot', 'toggle_option', 'purchase_document', 'reopen_cash', 'warehouse', 'receipt', 'transfer', 'receive_transfer', 'supplier', 'purchase', 'purchase_confirm', 'purchase_close', 'purchase_receive', 'purchase_reverse', 'stock_adjust', 'stock_count', 'expense', 'customer', 'customer_credit', 'coupon', 'open_cash', 'close_cash', 'cash_movement', 'pos_sale', 'payment', 'verify_payment', 'confirm', 'cancel', 'delivery', 'return', 'refund', 'settings', 'restore_settings'];
        foreach (['owner', 'cashier', 'warehouse', 'catalog', 'buyer', 'platform'] as $role) {
            $allowed = match ($role) {
                'owner' => $actions,
                'cashier' => ['customer', 'open_cash', 'close_cash', 'pos_sale', 'payment'],
                'warehouse' => ['receipt', 'transfer', 'receive_transfer'],
                default => [],
            };
            $this->actingAs($this->users[$role]);
            foreach ($actions as $action) {
                $this->operation($action)->assertStatus(in_array($action, $allowed, true) ? 422 : 403);
            }
        }
        $this->context();
        $this->assertSame(0, DB::table('orders')->where('tenant_id', $this->tenant)->count());
        $this->assertSame(0, DB::table('cash_sessions')->where('tenant_id', $this->tenant)->count());
    }

    public function test_staff_without_mfa_cannot_use_their_management_options(): void
    {
        $this->users['cashier']->forceFill(['two_factor_confirmed_at' => null])->save();
        $this->actingAs($this->users['cashier'])->get('/gestion/'.$this->slug.'/operacion/pos')->assertRedirect('/settings/security');
        $this->operation('open_cash', ['warehouse_id' => $this->warehouse, 'opening_minor' => 10000])->assertRedirect('/settings/security');
        $this->context();
        $this->assertSame(0, DB::table('cash_sessions')->where('tenant_id', $this->tenant)->count());
    }

    public function test_cashier_completes_walk_in_sale_change_and_cash_closure_without_creating_online_access(): void
    {
        $cash = $this->openCash();
        $this->operation('customer', ['name' => 'Nuevo cliente presencial', 'phone' => '000000003', 'marketing_consent' => false])->assertRedirect()->assertSessionHasNoErrors();
        $this->context();
        $customer = DB::table('customers')->where('tenant_id', $this->tenant)->where('name', 'Nuevo cliente presencial')->first();
        $this->assertNull($customer->user_id);
        $this->assertSame(0, (int) $customer->credit_limit_minor);
        $this->operation('pos_sale', [...$this->orderData(), 'customer_id' => $customer->id, 'cash_session_id' => $cash, 'cash_minor' => 1250, 'cash_received_minor' => 2000, 'delivered_now' => true])->assertRedirect()->assertSessionHasNoErrors();
        $this->context();
        $order = DB::table('orders')->where('tenant_id', $this->tenant)->sole();
        $this->assertSame('confirmed', $order->status);
        $this->assertSame('delivered', $order->delivery_status);
        $this->assertSame('pos', $order->channel);
        $this->assertSame(750, (int) $order->change_minor);
        $this->assertSame(1250, (int) DB::table('cash_entries')->where('cash_session_id', $cash)->sum('amount_minor'));
        $this->operation('close_cash', ['cash_session_id' => $cash, 'counted_minor' => 11250])->assertRedirect()->assertSessionHasNoErrors();
        $this->context();
        $this->assertNotNull(DB::table('cash_sessions')->where('id', $cash)->value('closed_at'));
        $this->assertSame(49, (int) DB::table('stock_positions')->where('tenant_id', $this->tenant)->where('product_id', $this->product)->value('physical'));
    }

    public function test_cashier_cannot_use_another_cash_session_warehouse_or_approve_digital_payments(): void
    {
        $otherCash = $this->openCash('second_cashier');
        $cash = $this->openCash();
        $this->operation('close_cash', ['cash_session_id' => $otherCash, 'counted_minor' => 10000])->assertUnprocessable();
        $this->operation('open_cash', ['warehouse_id' => $this->restrictedWarehouse, 'opening_minor' => 10000])->assertForbidden();
        $this->operation('pos_sale', [...$this->orderData(), 'cash_session_id' => $cash, 'cash_minor' => 0, 'payments' => [['method' => 'yape', 'amount_minor' => 1250, 'reference' => 'SYNTHETIC-ONLY']]])->assertUnprocessable();
        $this->operation('customer', ['name' => 'Crédito no autorizado', 'marketing_consent' => false, 'credit_limit_minor' => 100000])->assertForbidden();
        $this->context();
        $this->assertNull(DB::table('cash_sessions')->where('id', $otherCash)->value('closed_at'));
        $this->assertSame(0, DB::table('orders')->where('tenant_id', $this->tenant)->count());
        $this->assertSame(0, DB::table('payments')->where('tenant_id', $this->tenant)->count());
    }

    public function test_online_buyer_cashier_and_owner_complete_collection_and_delivery_with_private_history(): void
    {
        $this->actingAs($this->users['buyer']);
        $this->postJson('/tienda/'.$this->slug.'/cotizar', ['items' => [['product_id' => $this->product, 'quantity' => 1, 'price_minor' => 1]], 'delivery_method' => 'pickup'])->assertOk()->assertJsonPath('total_minor', 1250);
        $this->postJson('/tienda/'.$this->slug.'/pedido', ['key' => (string) Str::uuid(), ...$this->orderData(), 'customer_id' => $this->physical, 'expected_total_minor' => 1250])->assertRedirect('/tienda/'.$this->slug.'/seguimiento')->assertSessionHasNoErrors();
        $this->context();
        $order = DB::table('orders')->where('tenant_id', $this->tenant)->sole();
        $this->assertSame($this->customer, (int) $order->customer_id);
        $this->assertSame('reserved', $order->status);
        $this->assertSame('web', $order->channel);
        $cash = $this->openCash();
        $this->operation('payment', ['order_id' => $order->id, 'amount_minor' => 1250, 'method' => 'cash', 'cash_session_id' => $cash])->assertRedirect()->assertSessionHasNoErrors();
        $this->operation('confirm', ['order_id' => $order->id])->assertForbidden();
        $this->actingAs($this->users['owner']);
        $this->operation('confirm', ['order_id' => $order->id])->assertRedirect()->assertSessionHasNoErrors();
        foreach (['preparing', 'ready', 'delivered'] as $status) {
            $this->operation('delivery', ['order_id' => $order->id, 'status' => $status])->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->actingAs($this->users['buyer'])->get('/tienda/'.$this->slug.'/cuenta/pedido/'.$order->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('order.delivery_status', 'delivered')->where('paid', 1250)->where('managing', false));
        $this->get('/mis-pedidos')->assertOk()->assertInertia(fn (Assert $page) => $page->has('orders', 1)->has('notifications', 6));
        $this->actingAs($this->users['other_buyer'])->get('/tienda/'.$this->slug.'/cuenta/pedido/'.$order->id)->assertNotFound();
        $this->actingAs($this->users['platform'])->get('/gestion/'.$this->slug.'/pedido/'.$order->id)->assertForbidden();
    }

    public function test_self_service_profile_cannot_change_credit_or_another_customers_identity(): void
    {
        $this->actingAs($this->users['buyer'])->post('/tienda/'.$this->slug.'/cuenta/perfil', ['name' => 'Perfil actualizado', 'phone' => '000000004', 'marketing_consent' => false, 'consent' => true, 'customer_id' => $this->physical, 'credit_limit_minor' => 999999, 'user_id' => $this->users['owner']->id])->assertRedirect()->assertSessionHasNoErrors();
        $this->context();
        $this->assertSame(5000, (int) DB::table('customers')->where('id', $this->customer)->value('credit_limit_minor'));
        $this->assertSame('Perfil actualizado', DB::table('customers')->where('id', $this->customer)->value('name'));
        $this->assertNull(DB::table('customers')->where('id', $this->physical)->value('user_id'));
    }

    public function test_online_customer_can_see_a_linked_in_store_purchase_without_staff_access(): void
    {
        $cash = $this->openCash();
        $this->operation('pos_sale', [...$this->orderData(), 'customer_id' => $this->customer, 'cash_session_id' => $cash, 'cash_minor' => 1250, 'delivered_now' => true])->assertRedirect()->assertSessionHasNoErrors();
        $this->context();
        $order = DB::table('orders')->where('tenant_id', $this->tenant)->sole();
        $this->assertSame('pos', $order->channel);
        $this->actingAs($this->users['buyer'])->get('/mis-pedidos')->assertOk()->assertInertia(fn (Assert $page) => $page->has('orders', 1)->where('orders.0.id', $order->id)->where('orders.0.total_minor', 1250)->where('orders.0.delivery_status', 'delivered'));
        $this->get('/tienda/'.$this->slug.'/cuenta/pedido/'.$order->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('order.channel', 'pos')->where('managing', false));
        $this->get('/gestion/'.$this->slug.'/operacion/pos')->assertForbidden();
    }

    public function test_registering_online_does_not_claim_a_walk_in_history_with_the_same_email(): void
    {
        Notification::fake();
        $this->app['auth']->forgetGuards();
        auth()->logout();
        $this->post('/tienda/'.$this->slug.'/cuenta/registro', ['name' => 'Comprador registrado', 'email' => 'walkin@example.test', 'password' => 'Synthetic-Password-For-Tests!', 'password_confirmation' => 'Synthetic-Password-For-Tests!', 'phone' => '000000005', 'consent' => true])->assertRedirect()->assertSessionHasNoErrors();
        $new = User::where('email', 'walkin@example.test')->sole();
        $this->assertAuthenticatedAs($new);
        $this->assertFalse($new->platform_owner);
        $this->context();
        $this->assertSame(0, DB::table('memberships')->where('user_id', $new->id)->count());
        $this->assertNull(DB::table('customers')->where('id', $this->physical)->value('user_id'));
        $this->assertSame(2, DB::table('customers')->where('tenant_id', $this->tenant)->where('email', 'walkin@example.test')->count());
        $this->get('/mis-pedidos')->assertRedirect(route('verification.notice'));
    }

    public function test_catalog_staff_can_create_products_but_cannot_receive_stock(): void
    {
        $this->actingAs($this->users['catalog'])->post('/gestion/'.$this->slug.'/productos', ['name' => 'Creado por catálogo', 'price_minor' => 2700, 'published' => true])->assertRedirect()->assertSessionHasNoErrors();
        $this->context();
        $this->assertTrue(DB::table('products')->where('tenant_id', $this->tenant)->where('name', 'Creado por catálogo')->exists());
        $this->operation('receipt', ['warehouse_id' => $this->warehouse, 'product_id' => $this->product, 'quantity' => 10, 'unit_cost_minor' => 700, 'supplier' => 'Proveedor', 'reference' => 'DENIED'])->assertForbidden();
    }

    public function test_buyer_without_memberships_enters_customer_account_instead_of_staff_dashboard(): void
    {
        auth()->logout();
        $this->post('/login', ['email' => $this->users['buyer']->email, 'password' => 'password'])->assertRedirect('/mi-cuenta');
        $this->get('/dashboard')->assertRedirect('/mi-cuenta');
    }

    public function test_acceptance_seed_refuses_public_credentials_and_real_mail_before_writing(): void
    {
        $before = DB::table('users')->count();
        $this->artisan('testing:demo', ['output' => public_path('role-credentials.json')])->assertFailed();
        config(['mail.default' => 'smtp']);
        $this->artisan('testing:demo', ['output' => storage_path('app/role-credentials.json')])->assertFailed();
        $this->assertSame($before, DB::table('users')->count());
        $this->assertFileDoesNotExist(public_path('role-credentials.json'));
    }

    public function test_verified_buyer_can_page_through_only_their_complete_store_history(): void
    {
        foreach (range(1, 21) as $index) {
            DB::table('orders')->insert(['id' => (string) Str::uuid(), 'tenant_id' => $this->tenant, 'warehouse_id' => $this->warehouse, 'customer_id' => $this->customer, 'channel' => 'web', 'status' => 'cancelled', 'delivery_method' => 'pickup', 'customer_name' => 'Historial sintético', 'phone' => '000000000', 'subtotal_minor' => 1250, 'discount_minor' => 0, 'delivery_minor' => 0, 'total_minor' => 1250, 'tracking_hash' => hash('sha256', Str::random(64)), 'created_at' => now()->subDays($index), 'expires_at' => now()->subDays($index)->addMinutes(30)]);
        }
        $this->actingAs($this->users['buyer'])->get('/tienda/'.$this->slug.'/cuenta')->assertOk()->assertInertia(fn (Assert $page) => $page->has('orders.data', 20)->where('orders.total', 21)->has('orders.links', 4));
        $this->get('/tienda/'.$this->slug.'/cuenta?page=2')->assertOk()->assertInertia(fn (Assert $page) => $page->has('orders.data', 1)->where('orders.current_page', 2));
        $this->actingAs($this->users['other_buyer'])->get('/tienda/'.$this->slug.'/cuenta?page=2')->assertOk()->assertInertia(fn (Assert $page) => $page->where('orders', null));
    }
}
