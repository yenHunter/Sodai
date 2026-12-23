<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Visitor\ProductCatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StorefrontProductListTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sort_select_offers_the_order_it_actually_uses(): void
    {
        $html = $this->get(route('visitor.products.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('value="newest"', $html);
        $this->assertStringNotContainsString('Relevance', $html);
    }

    public function test_the_default_order_is_newest_first_and_price_sort_still_works(): void
    {
        $cheapOlder = Product::factory()->create([
            'name' => 'Cheap Older Mug',
            'created_at' => now()->subDays(2),
        ]);
        $cheapOlder->variants()->update(['price' => 100]);
        $cheapOlder->refreshPriceAndStockCache();

        $dearNewer = Product::factory()->create(['name' => 'Dear Newer Mug']);
        $dearNewer->variants()->update(['price' => 900]);
        $dearNewer->refreshPriceAndStockCache();

        $this->get(route('visitor.products.index'))
            ->assertOk()
            ->assertSeeInOrder([$dearNewer->name, $cheapOlder->name]);

        $this->get(route('visitor.products.index', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeInOrder([$cheapOlder->name, $dearNewer->name]);
    }

    /**
     * A discount makes a product cheaper on the shelf, so the shop has to sort
     * and filter on the price after it — not on the list price in min_price and
     * max_price, which nobody is charged.
     */
    public function test_price_sort_and_filter_use_the_price_after_discount(): void
    {
        // 500 with 10% off costs 450, less than the 480 board beside it even
        // though its list price is higher.
        $discounted = Product::factory()->create([
            'name' => 'Discounted Mug',
            'created_at' => now()->subDays(2),
        ]);
        $discounted->variants()->update([
            'price' => 500,
            'discount_type' => 'percentage',
            'discount_value' => 10,
        ]);
        $discounted->refreshPriceAndStockCache();

        $regular = Product::factory()->create(['name' => 'Regular Board']);
        $regular->variants()->update(['price' => 480]);
        $regular->refreshPriceAndStockCache();

        // Variants at 600 (10% off, so 540) and 900: dearest payable price 900.
        $multi = Product::factory()->create(['name' => 'Multi Variant Tote']);
        $multi->variants()->update([
            'price' => 600,
            'discount_type' => 'percentage',
            'discount_value' => 10,
        ]);
        ProductVariant::factory()->create([
            'product_id' => $multi->id,
            'price' => 900,
            'is_default' => false,
        ]);
        $multi->refreshPriceAndStockCache();

        $this->get(route('visitor.products.index', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeInOrder([$discounted->name, $regular->name, $multi->name]);

        $this->get(route('visitor.products.index', ['sort' => 'price_desc']))
            ->assertOk()
            ->assertSeeInOrder([$multi->name, $regular->name, $discounted->name]);

        // 460–500 hides the mug that now costs 450 and the tote that starts at
        // 540; only the 480 board belongs on that shelf.
        $this->get(route('visitor.products.index', ['price_min' => 460, 'price_max' => 500]))
            ->assertOk()
            ->assertSee($regular->name)
            ->assertDontSee($discounted->name)
            ->assertDontSee($multi->name);

        // The slider bounds describe the same payable prices.
        $bounds = app(ProductCatalogService::class)->getPriceBounds();

        $this->assertSame(450.0, $bounds['min']);
        $this->assertSame(900.0, $bounds['max']);
    }

    /**
     * A card prints "From" the entry price, so both sort directions must use
     * that same number. Sorting high to low by the dearest variant used to put
     * "From ৳500" above "From ৳1,500", because the ৳500 product also sells a
     * ৳3,000 variant.
     */
    public function test_price_sort_orders_by_the_from_price_in_both_directions(): void
    {
        $wide = Product::factory()->create([
            'name' => 'Wide Range Mug',
            'created_at' => now()->subDays(3),
        ]);
        $wide->variants()->update(['price' => 500]);
        ProductVariant::factory()->create([
            'product_id' => $wide->id,
            'price' => 3000,
            'is_default' => false,
        ]);
        $wide->refreshPriceAndStockCache();

        $dear = Product::factory()->create([
            'name' => 'Dear Single Board',
            'created_at' => now()->subDays(2),
        ]);
        $dear->variants()->update(['price' => 1500]);
        $dear->refreshPriceAndStockCache();

        $middle = Product::factory()->create(['name' => 'Middle Single Tray']);
        $middle->variants()->update(['price' => 600]);
        $middle->refreshPriceAndStockCache();

        // The card really does read "From ৳500"; the ৳3,000 variant is not
        // the price the product advertises.
        $this->assertSame('From '.money(500), $wide->payable_price_label);

        $this->get(route('visitor.products.index', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeInOrder([$wide->name, $middle->name, $dear->name]);

        $this->get(route('visitor.products.index', ['sort' => 'price_desc']))
            ->assertOk()
            ->assertSeeInOrder([$dear->name, $middle->name, $wide->name]);
    }

    /**
     * The percent badge sits beside the struck price, so it has to describe
     * the entry variant too. It read the default variant's discount, which
     * contradicted the sticker whenever the cheapest buyable configuration
     * was a different variant.
     */
    public function test_the_percent_badge_describes_the_entry_variant(): void
    {
        // Cheapest buyable configuration: 500 list, 20% off, so 400. The
        // default variant costs 1,000 and is not on offer.
        $entryDiscounted = Product::factory()->create(['name' => 'Entry Discount Mug']);
        $entryDiscounted->variants()->update(['price' => 1000]);
        ProductVariant::factory()->create([
            'product_id' => $entryDiscounted->id,
            'price' => 500,
            'discount_type' => 'percentage',
            'discount_value' => 20,
            'is_default' => false,
        ]);
        $entryDiscounted->refreshPriceAndStockCache();
        $entryDiscounted = $entryDiscounted->refresh();

        // Only the 2,000 default variant is on offer. The 500 entry variant is
        // full price, so the card shows no strike and no badge.
        $siblingDiscounted = Product::factory()->create(['name' => 'Sibling Discount Board']);
        $siblingDiscounted->variants()->update([
            'price' => 2000,
            'discount_type' => 'percentage',
            'discount_value' => 25,
        ]);
        ProductVariant::factory()->create([
            'product_id' => $siblingDiscounted->id,
            'price' => 500,
            'is_default' => false,
        ]);
        $siblingDiscounted->refreshPriceAndStockCache();
        $siblingDiscounted = $siblingDiscounted->refresh();

        $this->assertSame(20.0, round($entryDiscounted->entry_discount_percentage));
        $this->assertSame(0.0, $siblingDiscounted->entry_discount_percentage);
        $this->assertSame('From '.money(400), $entryDiscounted->payable_price_label);

        $html = $this->get(route('visitor.products.index'))->assertOk()->getContent();

        // The badge repeats the struck pair: 500 list cut to 400.
        $this->assertStringContainsString('class="percentage" data-price-badge>20%', $html);
        $this->assertStringContainsString('class="old-price">'.money(500).'</span>', $html);

        // No badge over a full-price "From" number: the span stays for the
        // swatch hover, hidden and empty of a discount.
        $this->assertStringContainsString('class="percentage d-none" data-price-badge>0%', $html);
        $this->assertStringNotContainsString('25%', $html);
    }

    public function test_feature_items_lists_the_products_marked_as_featured(): void
    {
        $featured = Product::factory()->create([
            'name' => 'Featured Board',
            'is_featured' => true,
            'created_at' => now()->subDay(),
        ]);
        $plain = Product::factory()->create([
            'name' => 'Plain Board',
            'is_featured' => false,
        ]);

        $featureBlock = Str::before($this->featuredSection(), 'Limited Time Offer');

        $this->assertStringContainsString($featured->name, $featureBlock);
        $this->assertStringNotContainsString($plain->name, $featureBlock);
    }

    public function test_limited_time_offer_lists_products_that_are_actually_discounted(): void
    {
        $discounted = Product::factory()->create([
            'name' => 'Discounted Tray',
            'created_at' => now()->subDay(),
        ]);
        $discounted->variants()->update([
            'price' => 500,
            'discount_type' => 'percentage',
            'discount_value' => 10,
        ]);
        $discounted->refreshPriceAndStockCache();

        $plain = Product::factory()->create(['name' => 'Plain Tray']);

        $offerBlock = Str::after($this->featuredSection(), 'Limited Time Offer');

        $this->assertStringContainsString($discounted->name, $offerBlock);
        $this->assertStringNotContainsString($plain->name, $offerBlock);
    }

    /**
     * The section used to be gated on the featured products alone, so a shop
     * with featured products and nothing discounted rendered the heading over
     * an empty state.
     */
    public function test_the_offer_column_is_hidden_when_nothing_is_discounted(): void
    {
        Product::factory()->create(['name' => 'Featured Board', 'is_featured' => true]);
        Product::factory()->create(['name' => 'Plain Board']);

        $this->get(route('visitor.index'))
            ->assertOk()
            ->assertSee('Feature Items')
            ->assertSee('Featured Board')
            // The card keeps the width it has beside the offer column instead
            // of stretching across the empty row.
            ->assertSee('ec-fre-section-solo', false)
            ->assertDontSee('Limited Time Offer');
    }

    /**
     * One price rule for a product with several variants: every storefront
     * card prints the price a customer pays to get in — "From" the cheapest
     * payable variant — struck through the entry list price when that variant
     * is discounted. A struck *range* was misleading: one discounted variant
     * made it look like every variant had been reduced.
     */
    public function test_every_card_prints_the_same_from_price(): void
    {
        $featured = Product::factory()->create(['name' => 'Range Mug', 'is_featured' => true]);
        $offered = Product::factory()->create(['name' => 'Range Tray', 'created_at' => now()->subDay()]);

        foreach ([$featured, $offered] as $product) {
            $product->variants()->update([
                'price' => 500,
                'discount_type' => 'percentage',
                'discount_value' => 10,
            ]);
            ProductVariant::factory()->create([
                'product_id' => $product->id,
                'price' => 900,
                'is_default' => false,
            ]);
            $product->refreshPriceAndStockCache();
        }

        $struck = money(500);
        $payable = 'From '.money(450);

        $section = $this->featuredSection();
        $listing = $this->get(route('visitor.products.index'))->assertOk()->getContent();

        $surfaces = [
            'feature' => Str::before($section, 'Limited Time Offer'),
            'offer' => Str::after($section, 'Limited Time Offer'),
            'listing' => $listing,
        ];

        foreach ($surfaces as $surface => $html) {
            $this->assertStringContainsString('class="old-price">'.$struck.'</span>', $html, "{$surface} struck entry price");
            $this->assertStringContainsString('class="new-price">'.$payable.'</span>', $html, "{$surface} from price");

            // A whole range is never struck through or printed as the price.
            $this->assertStringNotContainsString(money(500).' – '.money(900), $html, "{$surface} struck range");
            $this->assertStringNotContainsString(money(450).' – '.money(900), $html, "{$surface} payable range");
        }
    }

    /**
     * A product can be both featured and discounted. Listing it twice made the
     * demo show the same mug in both columns, so the offer column picks the
     * next discounted product instead.
     */
    public function test_the_offer_column_skips_products_already_in_feature_items(): void
    {
        $shared = Product::factory()->create(['name' => 'Shared Mug', 'is_featured' => true]);
        $shared->variants()->update([
            'price' => 500,
            'discount_type' => 'percentage',
            'discount_value' => 10,
        ]);
        $shared->refreshPriceAndStockCache();

        $offerOnly = Product::factory()->create([
            'name' => 'Offer Tray',
            'created_at' => now()->subDay(),
        ]);
        $offerOnly->variants()->update([
            'price' => 300,
            'discount_type' => 'percentage',
            'discount_value' => 10,
        ]);
        $offerOnly->refreshPriceAndStockCache();

        $section = $this->featuredSection();
        $featureBlock = Str::before($section, 'Limited Time Offer');
        $offerBlock = Str::after($section, 'Limited Time Offer');

        $this->assertStringContainsString($shared->name, $featureBlock);
        $this->assertStringNotContainsString($shared->name, $offerBlock);
        $this->assertStringContainsString($offerOnly->name, $offerBlock);
    }

    public function test_no_struck_price_when_only_a_sibling_variant_is_pricier(): void
    {
        $product = Product::factory()->create(['name' => 'Plain Range Mug', 'is_featured' => true]);
        $product->variants()->update(['price' => 500]);
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 900,
            'is_default' => false,
        ]);
        $product->refreshPriceAndStockCache();

        $featureBlock = Str::before($this->featuredSection(), 'Limited Time Offer');

        // Nothing is on offer, so there is no struck price — and the card
        // still tells the shopper what getting in costs.
        $this->assertStringNotContainsString('old-price', $featureBlock);
        $this->assertStringContainsString('class="new-price">From '.money(500).'</span>', $featureBlock);
    }

    public function test_card_never_prints_a_price_from_a_sold_out_variant(): void
    {
        $product = Product::factory()->create(['name' => 'Sold Out Cheap Mug', 'is_featured' => true]);
        $product->variants()->update(['price' => 500, 'stock_quantity' => 0]);
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 900,
            'stock_quantity' => 3,
            'is_default' => false,
        ]);
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price' => 1200,
            'stock_quantity' => 2,
            'is_default' => false,
        ]);
        $product->refreshPriceAndStockCache();

        $featureBlock = Str::before($this->featuredSection(), 'Limited Time Offer');

        // "From" starts at the cheapest buyable variant, and the sold-out
        // ৳500 configuration is not advertised anywhere on the card.
        $this->assertStringContainsString('class="new-price">From '.money(900).'</span>', $featureBlock);
        $this->assertStringNotContainsString(money(500), $featureBlock);
    }

    public function test_the_offer_column_renders_without_any_featured_products(): void
    {
        $discounted = Product::factory()->create(['name' => 'Discounted Tray']);
        $discounted->variants()->update([
            'price' => 500,
            'discount_type' => 'percentage',
            'discount_value' => 10,
        ]);
        $discounted->refreshPriceAndStockCache();

        $this->get(route('visitor.index'))
            ->assertOk()
            ->assertSee('Limited Time Offer')
            ->assertSee('Discounted Tray')
            ->assertDontSee('Feature Items');
    }

    private function featuredSection(): string
    {
        $html = $this->get(route('visitor.index'))->assertOk()->getContent();

        $section = Str::between($html, '<!-- Featured Products Start -->', '<!-- Featured Products End -->');

        $this->assertNotSame('', trim($section), 'The feature and offer section did not render.');

        return $section;
    }
}
