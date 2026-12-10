<?php

namespace Tests\Unit;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Services\Admin\ProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductAccessorsTest extends TestCase
{
    use RefreshDatabase;

    // ─────────────────────────────────────────────
    // DISCOUNT ACCESSORS (bug: read non-existent `price` column)
    // ─────────────────────────────────────────────

    public function test_discount_amount_and_percentage_are_computed_from_list_price(): void
    {
        [$product] = $this->makeProductWithVariant([
            'price' => 100,
            'discount_type' => 'percentage',
            'discount_value' => 20,
        ]);

        $this->assertSame(100.0, (float) $product->max_price);
        $this->assertSame(80.0, $product->final_price);
        $this->assertSame(20.0, $product->discount_amount);
        $this->assertSame(20.0, $product->discount_percentage);
        $this->assertTrue($product->has_discount);
    }

    public function test_product_without_variant_discount_has_no_discount(): void
    {
        [$product] = $this->makeProductWithVariant(['price' => 100]);

        $this->assertSame(0.0, $product->discount_amount);
        $this->assertSame(0.0, $product->discount_percentage);
        $this->assertFalse($product->has_discount);
    }

    // ─────────────────────────────────────────────
    // LOW STOCK ACCESSOR (bug: read non-existent variant columns)
    // ─────────────────────────────────────────────

    public function test_low_stock_uses_total_stock_and_inventory_threshold_setting(): void
    {
        Setting::setMany('inventory', ['default_low_stock_threshold' => '10']);

        [$product] = $this->makeProductWithVariant(['stock_quantity' => 8]);

        $this->assertSame(8, $product->total_stock);
        $this->assertTrue($product->is_low_stock);
        $this->assertSame('Low Stock', $product->stock_status);
    }

    public function test_out_of_stock_product_is_not_low_stock(): void
    {
        Setting::setMany('inventory', ['default_low_stock_threshold' => '10']);

        [$product] = $this->makeProductWithVariant(['stock_quantity' => 0]);

        $this->assertTrue($product->is_out_of_stock);
        $this->assertFalse($product->is_low_stock);
        $this->assertSame('Out of Stock', $product->stock_status);
    }

    public function test_low_stock_falls_back_to_default_threshold_of_five(): void
    {
        // No inventory setting seeded — the accessor must fall back to 5.
        [$low] = $this->makeProductWithVariant(['stock_quantity' => 5]);
        [$ok] = $this->makeProductWithVariant(['stock_quantity' => 6]);

        $this->assertTrue($low->is_low_stock);
        $this->assertFalse($ok->is_low_stock);
    }

    // ─────────────────────────────────────────────
    // DELETION GUARD (bug: compared product ID against cart_items.product_variant_id)
    // ─────────────────────────────────────────────

    public function test_product_in_a_customer_cart_cannot_be_deleted(): void
    {
        [$product, $variant] = $this->makeProductWithVariant();

        CartItem::factory()->create(['product_variant_id' => $variant->id]);

        $this->assertFalse($product->canDelete());
        $this->assertStringContainsString('carts', $product->deletion_block_reason);
    }

    public function test_product_without_cart_items_can_be_deleted(): void
    {
        [$product] = $this->makeProductWithVariant();

        $this->assertTrue($product->canDelete());
        $this->assertNull($product->deletion_block_reason);
    }

    // ─────────────────────────────────────────────
    // HAS_VARIANTS (cached count — used to be one query per product)
    // ─────────────────────────────────────────────

    public function test_simple_product_has_no_real_variants(): void
    {
        [$product] = $this->makeProductWithVariant();

        $product->refreshPriceAndStockCache();

        $this->assertSame(0, $product->refresh()->variant_count);
        $this->assertFalse($product->has_variants);
    }

    public function test_has_variants_reads_the_cached_count_without_querying(): void
    {
        [$product, $variant] = $this->makeProductWithVariant();
        $variant->optionValues()->attach($this->optionValue('Color', 'Sage')->id);

        $product->refreshPriceAndStockCache();
        $product = $product->refresh();

        $this->assertSame(1, $product->variant_count);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->assertTrue($product->has_variants);
        $this->assertCount(0, DB::getQueryLog());
    }

    public function test_deactivated_variant_still_counts_as_a_real_variant(): void
    {
        [$product, $variant] = $this->makeProductWithVariant();
        $variant->optionValues()->attach($this->optionValue('Color', 'Clay')->id);
        $variant->update(['is_active' => false]);

        $product->refreshPriceAndStockCache();

        // has_variants has never meant "currently purchasable": a retired
        // variant still makes the product a multi-variant product.
        $this->assertSame(1, $product->refresh()->variant_count);
        $this->assertTrue($product->has_variants);
    }

    public function test_variant_count_follows_the_variant_through_the_admin_service(): void
    {
        [$product, $variant] = $this->makeProductWithVariant();

        $this->assertFalse($product->refresh()->has_variants);

        $variant->optionValues()->attach($this->optionValue('Size', '350 ml')->id);
        app(ProductService::class)->updateVariantStock($variant, 4);

        $this->assertSame(1, $product->refresh()->variant_count);
        $this->assertTrue($product->has_variants);
    }

    // ─────────────────────────────────────────────
    // ENTRY PRICE (bug: a sold-out variant set the advertised price)
    // ─────────────────────────────────────────────

    public function test_entry_price_and_strike_skip_a_sold_out_variant(): void
    {
        $product = Product::factory()->create();

        // Cheapest by far, but nobody can buy it.
        $product->variants()->update(['price' => 500, 'stock_quantity' => 0]);

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 900,
            'stock_quantity' => 4,
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'is_default' => false,
        ]);
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 1200,
            'stock_quantity' => 2,
            'is_default' => false,
        ]);

        $product->refreshPriceAndStockCache();
        $product = $product->refresh();

        // The advertised and sortable entry price is ৳810, not the sold-out
        // variant's ৳500. The struck figure is that same variant's ৳900 list
        // price, so the pair describes one buyable configuration.
        $this->assertSame(810.0, (float) $product->min_final_price);
        $this->assertSame(1200.0, (float) $product->max_final_price);
        $this->assertSame(900.0, (float) $product->entry_list_price);
        $this->assertSame('From '.money(810), $product->payable_price_label);
        $this->assertTrue($product->price_range_discounted);
        $this->assertSame(money(900), $product->list_entry_price_label);
    }

    public function test_sold_out_product_still_shows_its_cheapest_price(): void
    {
        $product = Product::factory()->create();
        $product->variants()->update(['price' => 500, 'stock_quantity' => 0]);
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 900,
            'stock_quantity' => 0,
            'is_default' => false,
        ]);

        $product->refreshPriceAndStockCache();
        $product = $product->refresh();

        // Nothing is buyable, so the card keeps a price instead of going
        // blank; the Sold Out flag is what tells the shopper.
        $this->assertFalse($product->is_in_stock);
        $this->assertSame(500.0, (float) $product->min_final_price);
        $this->assertSame(900.0, (float) $product->max_final_price);
        $this->assertSame('From '.money(500), $product->payable_price_label);
        $this->assertFalse($product->price_range_discounted);
    }

    // ─────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────

    /**
     * Product with exactly one deterministic variant. Reuses the
     * factory's auto-created default variant when present, otherwise
     * creates one — then refreshes the denormalized price/stock cache.
     *
     * @return array{0: Product, 1: ProductVariant}
     */
    /**
     * A shared option value, the way the admin form creates one.
     */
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

    private function makeProductWithVariant(array $variantAttributes = []): array
    {
        $product = Product::factory()->create();

        $variant = $product->variants()->first();
        if ($variant) {
            $variant->update($variantAttributes);
        } else {
            $variant = ProductVariant::factory()
                ->create($variantAttributes + ['product_id' => $product->id, 'is_default' => true]);
        }

        $product->refreshPriceAndStockCache();

        return [$product->refresh(), $variant->refresh()];
    }
}
