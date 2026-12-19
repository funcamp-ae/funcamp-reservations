<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\StoreCatalogAdmin;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StoreCatalogAdminTest extends TestCase
{
    public function createApplication()
    {
        $cachePath = $_ENV['APP_ROUTES_CACHE'] ?? null;
        $_ENV['APP_ROUTES_CACHE'] = sys_get_temp_dir().DIRECTORY_SEPARATOR.'icamp-catalog-test-'.bin2hex(random_bytes(8)).'.php';

        try {
            return parent::createApplication();
        } finally {
            if ($cachePath === null) {
                unset($_ENV['APP_ROUTES_CACHE']);
            } else {
                $_ENV['APP_ROUTES_CACHE'] = $cachePath;
            }
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'store_admin_fixture',
            'database.connections.store_admin_fixture' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);

        Schema::create('stocks', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->decimal('selling_price', 8, 2);
            $table->string('image')->nullable();
            $table->integer('quantity');
        });

        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key');
            $table->text('value')->nullable();
        });

        foreach (['store_products', 'store_services'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name): void {
                $table->id();
                $table->string('name');
                $table->string('name_ar')->nullable();
                $table->string('name_en')->nullable();
                $table->text('description')->nullable();
                $table->text('description_ar')->nullable();
                $table->text('description_en')->nullable();
                $table->unsignedBigInteger('record_order_id')->nullable();
                $table->decimal('unit_price', 19, 4);
                $table->char('currency', 3);
                $table->boolean('active');
                if ($name === 'store_products') {
                    $table->boolean('is_rentable')->default(false);
                }
                $table->string('image_url')->nullable();
                $table->timestamps();
            });
        }

        Schema::create('store_product_stock', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_product_id')->unique()->constrained();
            $table->integer('available_quantity');
            $table->timestamps();
        });

        (require database_path('migrations/2026_12_18_000001_add_deleted_at_to_store_catalog_tables.php'))->up();
    }

    public function test_catalog_routes_require_the_dashboard_store_permissions(): void
    {
        $routes = app('router')->getRoutes();
        foreach (['index', 'create', 'edit', 'save', 'update', 'destroy', 'move'] as $name) {
            $middleware = $routes->getByName('funcamp-catalog.'.$name)->gatherMiddleware();

            $this->assertContains('auth', $middleware);
            $this->assertContains('admin', $middleware);
            $this->assertContains('can:store.show', $middleware);
            if ($name !== 'index') {
                $this->assertContains('can:store.manage', $middleware);
            }
        }
    }

    public function test_deleting_catalog_items_hides_them_and_preserves_their_records(): void
    {
        $this->withoutMiddleware();
        $catalog = app(StoreCatalogAdmin::class);
        $product = ['name' => 'Firewood', 'unit_price' => '30.00', 'active' => true];
        $catalog->save('products', null, $product + ['stock_change' => 3], null);
        $catalog->save('products', null, array_replace($product, ['name' => 'Ice', 'active' => false]), null);
        $catalog->save('services', null, ['name' => 'Camp cleaning', 'unit_price' => '0.00', 'active' => true], null);

        $productId = DB::table('store_products')->where('name', 'Firewood')->value('id');
        $serviceId = DB::table('store_services')->where('name', 'Camp cleaning')->value('id');
        $params = ['type' => 'products', 'id' => $productId];
        $productDeleteUrl = route('funcamp-catalog.destroy', $params);

        $this->post($productDeleteUrl, ['_method' => 'DELETE'])
            ->assertRedirect(route('funcamp-catalog.index', ['type' => 'products']))
            ->assertSessionHas('success', __('store_catalog.deleted'));
        $this->deleteJson(route('funcamp-catalog.destroy', ['type' => 'services', 'id' => $serviceId]))
            ->assertOk()
            ->assertJsonPath('message', __('store_catalog.deleted'));

        $this->assertSoftDeleted('store_products', ['id' => $productId, 'active' => false]);
        $this->assertSoftDeleted('store_services', ['id' => $serviceId, 'active' => false]);
        $this->assertDatabaseHas('store_product_stock', ['store_product_id' => $productId, 'available_quantity' => 3]);
        $this->getJson(route('funcamp-catalog.index'))
            ->assertOk()
            ->assertJsonCount(1, 'products.items')
            ->assertJsonPath('products.items.0.name', 'Ice')
            ->assertJsonCount(0, 'services.items');
        $this->get(route('funcamp-catalog.edit', $params))->assertNotFound();
        $this->putJson(route('funcamp-catalog.update', $params), $product)->assertNotFound();
        $this->deleteJson($productDeleteUrl)->assertNotFound();
    }

    public function test_it_copies_stock_details_without_changing_legacy_quantities_and_accepts_free_services(): void
    {
        $sourceId = DB::table('stocks')->insertGetId([
            'name' => 'Firewood',
            'image' => 'images/firewood.jpg',
            'selling_price' => '30.00',
            'quantity' => 25,
        ]);
        $catalog = app(StoreCatalogAdmin::class);

        $catalog->save('products', null, [
            'mode' => 'copy',
            'source_stock_id' => $sourceId,
            'name_ar' => 'حطب',
            'stock_change' => 3,
            'active' => true,
        ], null);
        $catalog->save('products', null, [
            'name' => 'Ice',
            'unit_price' => '10.00',
            'stock_change' => 1,
            'active' => true,
        ], null);
        $catalog->save('services', null, [
            'name' => 'Welcome briefing',
            'unit_price' => '0.00',
            'active' => true,
        ], null);

        $copied = DB::table('store_products')->where('name', 'Firewood')->first();
        $this->assertStringEndsWith('/storage/images/firewood.jpg', $copied->image_url);
        $this->assertDatabaseHas('store_products', ['id' => $copied->id, 'name_ar' => 'حطب', 'unit_price' => 30]);
        $this->assertDatabaseHas('store_products', ['name' => 'Ice', 'unit_price' => 10, 'currency' => 'AED']);
        $this->assertDatabaseHas('store_product_stock', ['store_product_id' => $copied->id, 'available_quantity' => 3]);
        $this->assertDatabaseHas('stocks', ['id' => $sourceId, 'quantity' => 25]);
        $this->assertDatabaseHas('store_services', ['name' => 'Welcome briefing', 'unit_price' => 0]);
        $this->assertDatabaseCount('store_product_stock', 2);
    }

    public function test_catalog_form_requests_return_json_for_create_update_and_validation(): void
    {
        $this->withoutMiddleware();
        $type = ['type' => 'products'];
        $saveUrl = route('funcamp-catalog.save', $type);
        $product = ['name' => 'Firewood', 'unit_price' => '30.00', 'active' => '1'];
        $headers = ['Accept' => 'application/json'];

        $this->post($saveUrl, $product + [
            'stock_change' => '3',
            'is_rentable' => '1',
            'description_en' => 'A bundle of dry firewood.',
            'description_ar' => 'حزمة حطب جاف.',
        ], $headers)
            ->assertOk()
            ->assertExactJson([
                'message' => __('store_catalog.saved'),
                'redirect_url' => route('funcamp-catalog.index', $type),
            ]);

        $id = DB::table('store_products')->where('name', 'Firewood')->value('id');
        $this->assertDatabaseHas('store_products', [
            'id' => $id, 'description_en' => 'A bundle of dry firewood.', 'description_ar' => 'حزمة حطب جاف.', 'is_rentable' => true,
        ]);
        $this->get(route('funcamp-catalog.edit', $type + ['id' => $id, 'modal' => 1]))
            ->assertOk()
            ->assertSee('A bundle of dry firewood.')->assertSee('حزمة حطب جاف.')
            ->assertSeeInOrder(['name="is_rentable"', 'value="1"', 'checked'], false)
            ->assertSeeInOrder(['name="stock_quantity"', 'value="3"', 'name="original_stock_quantity"'], false);
        $updateUrl = route('funcamp-catalog.update', $type + ['id' => $id]);
        $this->post($updateUrl, $product + ['_method' => 'PUT', 'stock_quantity' => '2', 'original_stock_quantity' => '3'], $headers)
            ->assertOk();
        $this->assertDatabaseHas('store_product_stock', ['store_product_id' => $id, 'available_quantity' => 2]);
        $this->assertDatabaseHas('store_products', ['id' => $id, 'description_en' => 'A bundle of dry firewood.']);

        DB::table('store_product_stock')->where('store_product_id', $id)->update(['available_quantity' => 1]);
        $this->putJson($updateUrl, $product + ['description_en' => null, 'stock_quantity' => 2, 'original_stock_quantity' => 2])->assertOk();
        $this->assertDatabaseHas('store_products', ['id' => $id, 'description_en' => null, 'description_ar' => 'حزمة حطب جاف.']);
        $this->assertDatabaseHas('store_product_stock', ['store_product_id' => $id, 'available_quantity' => 1]);

        $this->post($updateUrl, $product + ['_method' => 'PUT', 'stock_quantity' => '-3'], $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('stock_quantity');
        $this->assertDatabaseHas('store_product_stock', ['store_product_id' => $id, 'available_quantity' => 1]);

        $this->putJson($updateUrl, $product + ['stock_quantity' => 0, 'original_stock_quantity' => 1, 'is_rentable' => false])->assertOk();
        $this->assertDatabaseHas('store_product_stock', ['store_product_id' => $id, 'available_quantity' => 0]);
        $this->assertDatabaseHas('store_products', ['id' => $id, 'is_rentable' => false]);
    }

    public function test_catalog_accepts_images_up_to_twenty_megabytes(): void
    {
        $this->withoutMiddleware();
        Storage::fake('public');

        $url = route('funcamp-catalog.save', ['type' => 'products']);
        $product = ['name' => 'Firewood', 'unit_price' => '30.00', 'active' => '1'];
        $headers = ['Accept' => 'application/json'];
        $image = UploadedFile::fake()->create('firewood.jpg', 20480, 'image/jpeg');

        $this->post($url, $product + ['image' => $image], $headers)->assertOk();
        Storage::disk('public')->assertExists('funcamp-store/catalog/'.$image->hashName());

        $oversized = UploadedFile::fake()->create('large.jpg', 20481, 'image/jpeg');
        $this->post($url, $product + ['image' => $oversized], $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');
    }

    public function test_catalog_endpoint_returns_products_and_services_with_separate_pages(): void
    {
        $this->withoutMiddleware();
        $catalog = app(StoreCatalogAdmin::class);
        for ($number = 1; $number <= 26; $number++) {
            $catalog->save('products', null, [
                'name' => 'Product '.$number, 'unit_price' => '10.00', 'active' => true,
            ], null);
        }
        $catalog->save('services', null, [
            'name' => 'Camp cleaning', 'unit_price' => '0.00', 'active' => true,
        ], null);

        $this->getJson(route('funcamp-catalog.index'))
            ->assertOk()
            ->assertJsonCount(25, 'products.items')
            ->assertJsonPath('products.has_more', true)
            ->assertJsonPath('services.items.0.name', 'Camp cleaning');

        $this->getJson(route('funcamp-catalog.index', ['products_page' => 2]))
            ->assertOk()
            ->assertJsonPath('products.page', 2)
            ->assertJsonPath('products.items.0.name', 'Product 26')
            ->assertJsonPath('products.has_more', false)
            ->assertJsonPath('services.page', 1);
    }

    public function test_catalog_arrows_swap_adjacent_positions_independently_for_products_and_services(): void
    {
        $this->withoutMiddleware();
        $catalog = app(StoreCatalogAdmin::class);
        foreach (['products', 'services'] as $type) {
            foreach (['One', 'Two'] as $name) {
                $catalog->save($type, null, ['name' => $name, 'unit_price' => '10.00', 'active' => true], null);
            }
        }

        $up = route('funcamp-catalog.move', ['type' => 'products', 'id' => 2]);
        $this->patch($up, ['direction' => 'up'])->assertRedirect()->assertSessionHas('success');
        $this->getJson(route('funcamp-catalog.index'))->assertOk()
            ->assertJsonPath('products.items.0.name', 'Two')->assertJsonPath('products.items.1.name', 'One')
            ->assertJsonPath('services.items.0.name', 'One');
        $this->patch($up, ['direction' => 'up'])->assertRedirect();
        $this->assertDatabaseHas('store_products', ['id' => 2, 'record_order_id' => 1]);

        $this->patch($up, ['direction' => 'down'])->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('store_products', ['id' => 2, 'record_order_id' => 2]);
        $this->patch(route('funcamp-catalog.move', ['type' => 'services', 'id' => 1]), ['direction' => 'down'])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('store_services', ['id' => 1, 'record_order_id' => 2]);
    }

    public function test_catalog_index_renders_items_without_a_loading_placeholder(): void
    {
        $this->withoutMiddleware();
        $this->withViewErrors([]);
        Gate::define('store.manage', static fn (?User $user): bool => true);
        app(StoreCatalogAdmin::class)->save('products', null, [
            'name' => 'Firewood',
            'unit_price' => '30.00',
            'active' => true,
        ], null);

        $this->get(route('funcamp-catalog.index', ['type' => 'products']))
            ->assertOk()
            ->assertSee('Firewood')
            ->assertSeeInOrder(['name="position"', 'value="1"'], false)
            ->assertDontSee(__('store_catalog.loading'));
    }

    public function test_catalog_can_move_an_item_directly_to_a_position_on_another_page(): void
    {
        $this->withoutMiddleware();
        $catalog = app(StoreCatalogAdmin::class);
        foreach (range(1, 26) as $number) {
            $catalog->save('products', null, ['name' => 'Product '.$number, 'unit_price' => '10.00', 'active' => true], null);
        }
        DB::table('store_products')->where('id', 26)->update(['record_order_id' => 192]);

        $route = route('funcamp-catalog.move', ['type' => 'products', 'id' => 26]);
        $this->patch($route, ['position' => 2])->assertRedirect()->assertSessionHas('success');
        $this->getJson(route('funcamp-catalog.index'))->assertOk()
            ->assertJsonPath('products.items.0.name', 'Product 1')
            ->assertJsonPath('products.items.1.name', 'Product 26')
            ->assertJsonPath('products.items.2.name', 'Product 2');
        $this->getJson(route('funcamp-catalog.index', ['products_page' => 2]))->assertOk()
            ->assertJsonPath('products.items.0.name', 'Product 25');

        $this->patchJson($route, ['position' => 27])->assertUnprocessable()->assertJsonValidationErrors('position');
        $this->assertDatabaseHas('store_products', ['id' => 26, 'record_order_id' => 2]);
    }

    public function test_modal_endpoints_return_only_the_catalog_form(): void
    {
        $this->withoutMiddleware();

        $this->get(route('funcamp-catalog.create', ['type' => 'products', 'modal' => 1, 'mode' => 'copy']))
            ->assertOk()
            ->assertViewIs('dashboard.funcamp-store.fields')
            ->assertViewHas('copyStock', true)
            ->assertSee('id="store-catalog-form"', false);
    }

    public function test_stock_quantity_replaces_available_stock_and_rejects_negative_values(): void
    {
        $catalog = app(StoreCatalogAdmin::class);
        $product = ['name' => 'Firewood', 'unit_price' => '30.00', 'active' => true];
        $catalog->save('products', null, $product + ['stock_change' => 5], null);
        $id = DB::table('store_products')->value('id');
        DB::table('store_product_stock')->where('store_product_id', $id)->update(['available_quantity' => 4]);

        $catalog->save('products', $id, $product + ['stock_quantity' => 2], null);
        $this->assertDatabaseHas('store_product_stock', ['store_product_id' => $id, 'available_quantity' => 2]);

        try {
            $catalog->save('products', $id, array_replace($product, ['unit_price' => '45.00', 'stock_quantity' => -3]), null);
            $this->fail('A negative stock quantity should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('stock_quantity', $exception->errors());
        }

        $this->assertDatabaseHas('store_products', ['id' => $id, 'unit_price' => 30]);
        $this->assertDatabaseHas('store_product_stock', ['store_product_id' => $id, 'available_quantity' => 2]);
    }
}
