<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CatalogOperationsTest extends TestCase
{
    private int $tenant;

    private int $product;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDatabaseName() !== 'sas_san_test') {
            throw new \RuntimeException('Isolated testing database required.');
        }
        DB::beginTransaction();
        $this->withoutVite();
        Storage::fake('local');
        $this->tenant = DB::table('tenants')->insertGetId(['name' => 'Catalog test', 'slug' => 'catalog-tools-test']);
        DB::select("select set_config('app.tenant_id', ?, true)", [(string) $this->tenant]);
        $this->owner = User::factory()->create();
        $this->owner->forceFill(['two_factor_secret' => encrypt('TEST'), 'two_factor_confirmed_at' => now()])->save();
        DB::table('memberships')->insert(['tenant_id' => $this->tenant, 'user_id' => $this->owner->id, 'role' => 'owner']);
        $this->actingAs($this->owner);
        $this->product = DB::table('products')->insertGetId(['tenant_id' => $this->tenant, 'sku' => 'SKU', 'name' => 'Product', 'price_minor' => 100, 'published' => true]);
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    public function test_inventory_pagination_preserves_the_transfer_and_kardex_views(): void
    {
        $source = DB::table('warehouses')->insertGetId(['tenant_id' => $this->tenant, 'name' => 'Depósito', 'branch' => 'Test']);
        $destination = DB::table('warehouses')->insertGetId(['tenant_id' => $this->tenant, 'name' => 'Tienda', 'branch' => 'Test']);
        for ($index = 0; $index < 26; $index++) {
            DB::table('transfers')->insert(['tenant_id' => $this->tenant, 'source_id' => $source, 'destination_id' => $destination, 'product_id' => $this->product, 'quantity' => 1]);
        }
        for ($index = 0; $index < 51; $index++) {
            DB::table('stock_movements')->insert(['tenant_id' => $this->tenant, 'warehouse_id' => $source, 'product_id' => $this->product, 'quantity' => 1, 'kind' => 'receipt', 'reason' => 'Prueba de paginación']);
        }
        $this->get('/gestion/catalog-tools-test/operacion/inventario?view=traslados')
            ->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('data.inventoryView', 'traslados')->has('data.transferHistory', 25)
            ->where('data.transferLinks.2.url', fn ($url) => str_contains($url, 'view=traslados') && str_contains($url, 'transfer_page=2')));
        $this->get('/gestion/catalog-tools-test/operacion/inventario?view=traslados&transfer_page=2')
            ->assertOk()->assertInertia(fn (Assert $page) => $page->where('data.inventoryView', 'traslados')->has('data.transferHistory', 1));
        $this->get('/gestion/catalog-tools-test/operacion/inventario?view=kardex')
            ->assertOk()->assertInertia(fn (Assert $page) => $page->where('data.inventoryView', 'kardex')
            ->where('data.pages.0.links.2.url', fn ($url) => str_contains($url, 'view=kardex') && str_contains($url, 'movement_page=2')));
        $this->getJson('/gestion/catalog-tools-test/operacion/inventario?view=desconocida')->assertUnprocessable();
    }

    public function test_new_product_returns_to_first_management_page_and_is_visible_with_a_large_catalog(): void
    {
        for ($index = 0; $index < 40; $index++) {
            DB::table('products')->insert(['tenant_id' => $this->tenant, 'sku' => 'BULK-'.$index, 'name' => 'Antiguo '.$index, 'price_minor' => 100]);
        }
        $this->from('/gestion/catalog-tools-test?page=2&q=Antiguo')->post('/gestion/catalog-tools-test/productos', [
            'name' => 'ZZZ producto recién creado', 'price_minor' => 1250, 'published' => true,
        ])->assertRedirect(route('manage.catalog', ['slug' => 'catalog-tools-test']));
        $this->get('/gestion/catalog-tools-test')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('products.current_page', 1)->where('products.data.0.name', 'ZZZ producto recién creado'));
    }

    public function test_product_image_does_not_replace_the_previous_management_page(): void
    {
        $image = UploadedFile::fake()->image('producto.png', 8, 8);
        $this->post('/gestion/catalog-tools-test/productos/'.$this->product.'/foto', ['image' => $image])->assertRedirect();
        $page = '/gestion/catalog-tools-test/productos/'.$this->product.'/fotos';
        $this->get($page)->assertOk();
        $this->get('/tienda/catalog-tools-test/producto/'.$this->product.'/foto')->assertOk();
        $this->assertSame(url($page), session()->previousUrl());
        $id = DB::table('product_images')->where('product_id', $this->product)->value('id');
        $this->patch($page.'/'.$id, ['alt_text' => 'Foto editada', 'sort_order' => 0, 'cover' => true])->assertRedirect($page);
        $this->get($page)->assertOk()->assertInertia(fn (Assert $response) => $response->where('images.0.alt_text', 'Foto editada'));
    }

    public function test_product_search_json_keeps_the_management_page_as_previous_url(): void
    {
        $this->get('/gestion/catalog-tools-test')->assertOk();
        $this->getJson('/gestion/catalog-tools-test/buscar-productos?q=Product')->assertOk();
        $this->assertSame(url('/gestion/catalog-tools-test'), session()->previousUrl());
    }

    public function test_scanning_uses_an_exact_code_before_fuzzy_matches_and_sku_collisions(): void
    {
        $code = '000012340099';
        DB::table('products')->where('id', $this->product)->update(['barcode' => $code, 'name' => 'ZZZ escaneado', 'price_minor' => 1250]);
        DB::table('products')->insert(['tenant_id' => $this->tenant, 'sku' => $code, 'name' => 'AAA SKU coincidente', 'price_minor' => 9900]);
        foreach (range(1, 35) as $index) {
            DB::table('products')->insert(['tenant_id' => $this->tenant, 'sku' => 'MATCH-'.$index, 'name' => 'AAA '.$code.' '.$index, 'price_minor' => 100]);
        }
        $this->getJson('/gestion/catalog-tools-test/buscar-productos?code='.$code)->assertOk()
            ->assertJsonCount(1)->assertJsonPath('0.id', $this->product)->assertJsonPath('0.price_minor', 1250)->assertJsonPath('0.barcode', $code);
        $this->getJson('/gestion/catalog-tools-test/buscar-productos?code=00001234')->assertOk()->assertExactJson([]);
        $this->getJson('/gestion/catalog-tools-test/buscar-productos?code=SKU')->assertOk()->assertJsonPath('0.id', $this->product);
        $this->getJson('/gestion/catalog-tools-test/buscar-productos?q=AAA')->assertOk()->assertJsonCount(30);
    }

    public function test_scanning_rejects_archived_foreign_and_invalid_codes(): void
    {
        $foreign = DB::table('tenants')->insertGetId(['name' => 'Foreign scan', 'slug' => 'foreign-scan']);
        DB::select("select set_config('app.tenant_id', ?, true)", [(string) $foreign]);
        DB::table('products')->insert(['tenant_id' => $foreign, 'sku' => 'FOREIGN', 'barcode' => '1234567890123', 'name' => 'Ajeno', 'price_minor' => 9900]);
        DB::select("select set_config('app.tenant_id', ?, true)", [(string) $this->tenant]);
        $this->getJson('/gestion/catalog-tools-test/buscar-productos?code=1234567890123')->assertOk()->assertExactJson([]);
        DB::table('products')->where('id', $this->product)->update(['archived' => true]);
        $this->getJson('/gestion/catalog-tools-test/buscar-productos?code=SKU')->assertOk()->assertExactJson([]);
        $this->getJson('/gestion/catalog-tools-test/buscar-productos?code='.str_repeat('1', 65))->assertUnprocessable();
    }

    public function test_csv_preview_is_read_only_then_confirm_is_exact_and_repeatable(): void
    {
        $csv = "sku,nombre,precio,categoria,grupo,publicado\nNEW,=1+1,10.50,Prueba,Grupo,1\n";
        $this->post('/gestion/catalog-tools-test/importar', ['file' => UploadedFile::fake()->createWithContent('catalog.csv', $csv)])->assertRedirect();
        $this->assertSame(1, DB::table('products')->count());
        $preview = session('import.'.$this->tenant);
        $this->assertIsArray($preview);
        $this->post('/gestion/catalog-tools-test/importar/confirmar', ['token' => $preview['token']])->assertRedirect();
        $this->post('/gestion/catalog-tools-test/importar/confirmar', ['token' => $preview['token']])->assertRedirect();
        $this->assertSame(2, DB::table('products')->count());
        $this->assertSame(1050, (int) DB::table('products')->where('sku', 'NEW')->value('price_minor'));
        $export = $this->get('/gestion/catalog-tools-test/exportar/productos')->assertOk();
        $this->assertStringContainsString("'=1+1", $export->streamedContent());
    }

    public function test_store_owner_and_platform_owner_can_publish_marketplace_sections_for_their_store(): void
    {
        $this->owner->forceFill(['platform_owner' => true])->save();

        $this->post('/gestion/catalog-tools-test/productos', [
            'sku' => 'URBAN-W',
            'name' => 'Casaca urbana mujer',
            'price_minor' => 9900,
            'compare_at_minor' => 13900,
            'published' => true,
            'category' => 'Casacas',
            'audience' => 'women',
            'trending' => true,
        ])->assertRedirect();

        $product = DB::table('products')->where('sku', 'URBAN-W')->firstOrFail();
        $this->assertSame('women', $product->audience);
        $this->assertTrue($product->trending);
        $this->assertSame(13900, (int) $product->compare_at_minor);
        $this->get('/?section=promotions')->assertOk()->assertSee('Casaca urbana mujer');
    }

    public function test_size_color_and_stock_remain_independent_for_each_variant(): void
    {
        foreach ([['M', 'Negro', 'VAR-M'], ['L', 'Azul', 'VAR-L']] as [$size, $color, $sku]) {
            $this->post('/gestion/catalog-tools-test/productos', [
                'sku' => $sku,
                'name' => 'Polo esencial',
                'price_minor' => 5900,
                'published' => true,
                'category' => 'Polos',
                'variant_group' => 'Polo esencial',
                'size' => $size,
                'color' => $color,
            ])->assertRedirect();
        }

        $medium = DB::table('products')->where('sku', 'VAR-M')->firstOrFail();
        $large = DB::table('products')->where('sku', 'VAR-L')->firstOrFail();
        $warehouse = DB::table('warehouses')->insertGetId(['tenant_id' => $this->tenant, 'name' => 'Variantes', 'branch' => 'Principal']);
        DB::table('stock_positions')->insert([
            ['tenant_id' => $this->tenant, 'warehouse_id' => $warehouse, 'product_id' => $medium->id, 'physical' => 7],
            ['tenant_id' => $this->tenant, 'warehouse_id' => $warehouse, 'product_id' => $large->id, 'physical' => 2],
        ]);

        $this->assertSame('M', $medium->size);
        $this->assertSame('Negro', $medium->color);
        $this->get('/tienda/catalog-tools-test/producto/'.$medium->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('product.size', 'M')
                ->where('product.color', 'Negro')
                ->where('available', 7)
                ->where('variants', fn ($variants) => collect($variants)->contains(fn ($variant) => $variant['id'] === $large->id && $variant['size'] === 'L' && $variant['color'] === 'Azul' && $variant['available'] === 2)));
    }

    public function test_uploaded_photo_is_reencoded_and_served_only_from_its_company(): void
    {
        $this->post('/gestion/catalog-tools-test/productos/'.$this->product.'/foto', ['image' => UploadedFile::fake()->image('photo.jpg', 200, 150)])->assertRedirect();
        $path = DB::table('products')->value('image_path');
        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('local')->assertExists($path);
        $this->get('/tienda/catalog-tools-test/producto/'.$this->product.'/foto')->assertOk()->assertHeader('Content-Type', 'image/webp');
        $other = DB::table('tenants')->insertGetId(['name' => 'Other', 'slug' => 'catalog-other-test']);
        $this->get('/tienda/catalog-other-test/producto/'.$this->product.'/foto')->assertNotFound();
    }

    public function test_security_headers_restrict_scripts_and_untrusted_hosts(): void
    {
        $response = $this->get('/tienda/catalog-tools-test')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        $this->get('http://untrusted.invalid/tienda/catalog-tools-test')->assertStatus(400);
    }
}
