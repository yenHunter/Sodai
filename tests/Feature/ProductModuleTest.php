<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use Tests\Traits\AdminTestHelpers;

class ProductModuleTest extends TestCase
{
    use AdminTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_a_sku_passed_to_the_product_model_is_ignored(): void
    {
        // SKUs live on product_variants; the products table has no sku column,
        // so the model must not accept one through mass assignment.
        $product = Product::create([
            'category_id' => Category::factory()->create()->id,
            'name' => 'Sku Ignored Product',
            'slug' => 'sku-ignored-product',
            'sku' => 'PRD-99999',
        ]);

        $this->assertNotNull($product->getKey());
        $this->assertArrayNotHasKey('sku', $product->getAttributes());
        $this->assertNotContains('sku', (new Product)->getFillable());
    }

    public function test_admin_listing_reads_the_cached_variant_count_from_the_query(): void
    {
        $admin = $this->createAdminWithPermissions(['product.view']);
        $product = Product::factory()->create(['name' => 'Variant Cached Product']);

        $default = $product->variants()->firstOrFail();
        $second = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'is_default' => false,
        ]);

        $default->optionValues()->attach($this->optionValue('Color', 'Sage')->id);
        $second->optionValues()->attach($this->optionValue('Color', 'Clay')->id);
        $product->refreshPriceAndStockCache();

        $response = $this->actingAsAdmin($admin)
            ->get(route('admin.ecommerce.product.index'));

        $response->assertOk();
        $response->assertSee('Variant Cached Product');

        // The index builds its rows with an explicit select(), so the cached
        // count has to be selected there. Without the column the accessor falls
        // back to a query and the page still looks right — this is the check
        // that notices.
        $response->assertViewHas('products', function ($products) use ($product): bool {
            $row = $products->firstWhere('id', $product->id);
            $this->assertNotNull($row);

            $this->assertArrayHasKey('variant_count', $row->getAttributes());
            $this->assertSame(2, $row->variant_count);

            DB::flushQueryLog();
            DB::enableQueryLog();

            $this->assertTrue($row->has_variants);
            $this->assertCount(0, DB::getQueryLog());

            return true;
        });
    }

    public function test_admin_listing_shows_the_default_variant_sku_and_the_real_variant_count(): void
    {
        $admin = $this->createAdminWithPermissions(['product.view']);
        $product = Product::factory()->create(['name' => 'Sku Row Product']);

        $default = $product->variants()->firstOrFail();
        $default->update(['sku' => 'SOD-ROW-DEFAULT']);

        $second = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'SOD-ROW-SECOND',
            'is_default' => false,
        ]);

        $default->optionValues()->attach($this->optionValue('Color', 'Sage')->id);
        $second->optionValues()->attach($this->optionValue('Color', 'Clay')->id);
        $product->refreshPriceAndStockCache();

        $response = $this->actingAsAdmin($admin)
            ->get(route('admin.ecommerce.product.index'));

        // Raw-content assertions on purpose: assertSeeText() strips tags through
        // SeeInHtml, and PHP's strip_tags() takes the `<=` in the admin layout's
        // inline theme script ("window.innerWidth <= 767") for the start of a tag
        // and deletes everything up to the next `>` — most of the body, table
        // included. Only the raw response can be asserted on below that script.
        $response->assertOk()
            // The products table has no sku column: the cell reads the default
            // variant's SKU, not $product->sku, which is always null.
            ->assertSee('SOD-ROW-DEFAULT')
            // From products.variant_count, not an unselected variants_count.
            ->assertSee('2 variants', false);
    }

    private function optionValue(string $option, string $value): ProductOptionValue
    {
        $model = ProductOption::firstOrCreate(
            ['slug' => Str::slug($option)],
            ['name' => $option]
        );

        return ProductOptionValue::firstOrCreate(
            ['product_option_id' => $model->id, 'slug' => Str::slug($value)],
            ['value' => $value]
        );
    }

    public function test_admin_can_view_product_index(): void
    {
        $admin = $this->createAdminWithPermissions(['product.view']);
        Product::factory()->count(3)->create();

        $this->actingAsAdmin($admin)
            ->get(route('admin.ecommerce.product.index'))
            ->assertOk();
    }

    public function test_product_index_search_filters_results(): void
    {
        $admin = $this->createAdminWithPermissions(['product.view']);
        Product::factory()->create(['name' => 'Blue Widget']);
        Product::factory()->create(['name' => 'Red Gadget']);

        $response = $this->actingAsAdmin($admin)
            ->get(route('admin.ecommerce.product.index', ['search' => 'Widget']));

        $response->assertOk();
        $response->assertViewHas('products', function ($products) {
            return $products->total() === 1;
        });
    }

    public function test_product_creation_requires_category(): void
    {
        $admin = $this->createAdminWithPermissions(['product.view', 'product.create']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.ecommerce.product.store'), [
                'name' => 'Test Product',
                'price' => 50,
            ])
            ->assertSessionHasErrors('category_id');
    }

    public function test_sku_is_auto_generated_on_create(): void
    {
        $admin = $this->createAdminWithPermissions(['product.view', 'product.create']);
        $category = Category::factory()->create();

        $this->actingAsAdmin($admin)->post(route('admin.ecommerce.product.store'), [
            'category_id' => $category->id,
            'name' => 'SKU Test Product',
            'is_active' => 'active',
            'variants' => [
                ['price' => 10, 'stock_quantity' => 5, 'low_stock_threshold' => 1, 'is_active' => 'active'],
            ],
        ]);

        $product = Product::where('name', 'SKU Test Product')->first();
        $this->assertNotEmpty($product->defaultVariant->sku);
    }

    public function test_admin_can_view_product_details_page(): void
    {
        $admin = $this->createAdminWithPermissions(['product.view']);
        $product = Product::factory()->create();

        $this->actingAsAdmin($admin)
            ->get(route('admin.ecommerce.product.show', $product))
            ->assertOk()
            ->assertViewIs('admin.ecommerce.product.details')
            ->assertSee($product->name);
    }

    public function test_admin_can_update_product(): void
    {
        $admin = $this->createAdminWithPermissions(['product.view', 'product.edit']);
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id, 'name' => 'Old Name']);
        $variant = $product->defaultVariant;

        $this->actingAsAdmin($admin)
            ->post(route('admin.ecommerce.product.update', $product), [
                'category_id' => $category->id,
                'name' => 'Updated Name',
                'is_active' => 'active',
                'variants' => [
                    [
                        'id' => $variant->id,
                        'price' => 150,
                        'stock_quantity' => 20,
                        'low_stock_threshold' => 5,
                        'is_active' => 'active',
                        'is_default' => 'true',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Updated Name']);
    }

    public function test_admin_can_quick_update_stock(): void
    {
        $admin = $this->createAdminWithPermissions(['product.view', 'product.edit']);
        $product = Product::factory()->create();
        $variant = $product->defaultVariant;
        $variant->update(['stock_quantity' => 10]);

        $this->actingAsAdmin($admin)
            ->patchJson(route('admin.ecommerce.product.stock.update', [$product, $variant]), [
                'stock_quantity' => 25,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock_quantity' => 25]);
    }

    public function test_product_with_orders_cannot_be_deleted(): void
    {
        // Adjust this test once OrderItem factory linkage is finalized;
        // placeholder assumes Product::canDelete() checks orderItems() relation.
        $admin = $this->createAdminWithPermissions(['product.view', 'product.delete']);
        $product = Product::factory()->create();

        OrderItem::factory()->create(['product_id' => $product->id]);

        $this->actingAsAdmin($admin)
            ->delete(route('admin.ecommerce.product.destroy', $product))
            ->assertRedirect();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'deleted_at' => null]);
    }

    public function test_out_of_stock_scope_excludes_products_with_stock(): void
    {
        Product::factory()->outOfStock()->create();
        Product::factory()->create(); // default variant has stock

        $this->assertEquals(1, Product::where('total_stock', '<=', 0)->count());
    }
}
