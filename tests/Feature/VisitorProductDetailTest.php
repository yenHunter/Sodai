<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VisitorProductDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_page_links_related_products_without_a_server_error(): void
    {
        $product = Product::factory()->create(['name' => 'Kizen Stoneware Mug']);
        $related = Product::factory()->create(['name' => 'Aoyama Ceramic Teapot']);

        $product->relatedProducts()->attach($related->id);
        $related->refreshPriceAndStockCache();
        $related->refresh();

        $response = $this->get(route('visitor.products.show', $product->slug));

        $response->assertOk();
        $response->assertSee('Related products');
        $response->assertSee('href="'.route('visitor.products.show', $related->slug).'"', false);
        $response->assertSee($related->name);
        $response->assertSee($related->price_range_label);
    }

    /**
     * The colour and size options used to be li elements with a click handler,
     * which a keyboard user could not reach. They are buttons now, so the class
     * that carries the value sits on a focusable control.
     */
    public function test_product_detail_variant_options_are_buttons(): void
    {
        $product = Product::factory()->create(['name' => 'Kizen Stoneware Mug']);
        $default = $product->variants()->firstOrFail();
        $second = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'SOD-MUG-CLAY-350',
            'is_default' => false,
        ]);

        $default->optionValues()->attach($this->optionValue('Color', 'Sage', '#9aa89b')->id);
        $second->optionValues()->attach($this->optionValue('Color', 'Clay', '#c9a98d')->id);
        $product->refreshPriceAndStockCache();

        $html = $this->get(route('visitor.products.show', $product->slug))
            ->assertOk()
            ->getContent();

        $this->assertSame(2, substr_count($html, 'class="variant-value-option"'));
        $this->assertMatchesRegularExpression('/<button[^>]*class="variant-value-option"/', $html);
        $this->assertDoesNotMatchRegularExpression('/<li[^>]*class="variant-value-option"/', $html);
    }

    public function test_product_card_swatches_are_buttons_that_take_focus(): void
    {
        $product = Product::factory()->create(['name' => 'Kizen Stoneware Mug']);
        $default = $product->variants()->firstOrFail();
        $second = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'SOD-MUG-CLAY-350',
            'is_default' => false,
        ]);

        $default->optionValues()->attach($this->optionValue('Color', 'Sage', '#9aa89b')->id);
        $second->optionValues()->attach($this->optionValue('Color', 'Clay', '#c9a98d')->id);
        $product->refreshPriceAndStockCache();

        $html = $this->get(route('visitor.products.index'))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<button[^>]*class="product-swatch-option"/', $html);

        // A button nobody can point at is not a control: the stylesheet must not
        // hand the swatch's pointer events back to the li around it.
        $css = file_get_contents(public_path('visitor/css/sodai.css'));
        $this->assertMatchesRegularExpression(
            '/\.ec-pro-color li \.product-swatch-option\s*\{([^}]*)\}/',
            $css
        );
        preg_match('/\.ec-pro-color li \.product-swatch-option\s*\{([^}]*)\}/', $css, $block);
        $this->assertStringNotContainsString('pointer-events', $block[1]);
    }

    private function optionValue(string $option, string $value, string $swatch): ProductOptionValue
    {
        $model = ProductOption::firstOrCreate(
            ['slug' => Str::slug($option)],
            ['name' => $option]
        );

        return ProductOptionValue::firstOrCreate(
            ['product_option_id' => $model->id, 'slug' => Str::slug($value)],
            ['value' => $value, 'swatch' => $swatch]
        );
    }
}
