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

    /**
     * The listing cards strike the default variant's list price, so the product
     * page has to show the same saving once the shopper clicks through.
     */
    public function test_product_page_shows_the_default_variants_struck_list_price(): void
    {
        $product = Product::factory()->create(['name' => 'Kizen Stoneware Mug']);
        $default = $product->variants()->firstOrFail();
        $default->update([
            'price' => 500,
            'discount_type' => 'percentage',
            'discount_value' => 10,
        ]);
        $default->optionValues()->attach($this->optionValue('Color', 'Sage', '#9aa89b')->id);
        $second = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'sku' => 'SOD-MUG-CLAY-350',
            'price' => 900,
            'is_default' => false,
        ]);
        $second->optionValues()->attach($this->optionValue('Color', 'Clay', '#c9a98d')->id);
        $product->refreshPriceAndStockCache();

        $html = $this->get(route('visitor.products.show', $product->slug))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/class="old-price"\s+id="variant-old-price"[^>]*>'.preg_quote(money(500), '/').'<\/span>/',
            $html
        );
        $this->assertStringNotContainsString('class="old-price d-none"', $html);

        // The variant script formats the same number when another variant is
        // picked, so the matrix has to carry the list price as well as the
        // final one.
        $this->assertMatchesRegularExpression('/"price":500(\.0+)?,/', $html);
        $this->assertMatchesRegularExpression('/"final_price":450(\.0+)?,/', $html);
    }

    public function test_product_page_hides_the_struck_price_when_nothing_is_discounted(): void
    {
        $product = Product::factory()->create(['name' => 'Hinoki Serving Board']);
        $product->variants()->update(['price' => 500, 'discount_type' => null, 'discount_value' => null]);
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 900,
            'is_default' => false,
        ]);
        $product->refreshPriceAndStockCache();

        $html = $this->get(route('visitor.products.show', $product->slug))
            ->assertOk()
            ->getContent();

        // A pricier sibling is not a discount: the strike stays empty instead
        // of repeating the price on show.
        $this->assertMatchesRegularExpression(
            '/class="old-price d-none"\s+id="variant-old-price"[^>]*><\/span>/',
            $html
        );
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
