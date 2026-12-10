<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'short_description',
        'description',
        'category_id',
        'brand_id',
        'is_active',
        'is_featured',
        'min_price',
        'max_price',
        'total_stock',
        'average_rating',
        'review_count',
        'total_sales',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'min_price' => 'decimal:2',
            'max_price' => 'decimal:2',
            'min_final_price' => 'decimal:2',
            'max_final_price' => 'decimal:2',
            'entry_list_price' => 'decimal:2',
            'total_stock' => 'integer',
            'variant_count' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'average_rating' => 'decimal:2',
            'review_count' => 'integer',
            'total_sales' => 'integer',
            'meta' => 'array',
        ];
    }

    // ─────────────────────────────────────────────
    // RELATIONSHIPS
    // ─────────────────────────────────────────────

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'product_tag')
            ->withTimestamps();
    }

    public function relatedProducts()
    {
        return $this->belongsToMany(
            Product::class,
            'product_relations',
            'product_id',
            'related_product_id'
        )->withTimestamps();
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function defaultVariant()
    {
        return $this->hasOne(ProductVariant::class)->where('is_default', true);
    }

    /**
     * Convenience proxy to the default variant's primary gallery image,
     * since images live on ProductVariant, not Product, in this schema.
     */
    public function primaryImage()
    {
        return $this->hasOneThrough(
            ProductImage::class,
            ProductVariant::class,
            'product_id',       // FK on product_variants referencing products
            'product_variant_id', // FK on product_images referencing product_variants
            'id',                // local key on products
            'id'                 // local key on product_variants
        )->where('product_variants.is_default', true)
            ->where('product_images.is_primary', true);
    }

    // ─────────────────────────────────────────────
    // ACCESSORS
    // ─────────────────────────────────────────────

    public function getFinalPriceAttribute(): float
    {
        return (float) ($this->defaultVariant?->final_price ?? $this->min_price);
    }

    /**
     * The price a card strikes through. The card prints the default variant's
     * final price, so the list price has to be that same variant's base price
     * — the cheapest or the priciest variant is a different configuration and
     * would advertise a discount the customer cannot get.
     */
    public function getListPriceAttribute(): float
    {
        $variant = $this->relationLoaded('defaultVariant')
            ? $this->defaultVariant
            : $this->defaultVariant()->first();

        return (float) ($variant?->price ?? $this->min_price);
    }

    public function getDiscountAmountAttribute(): float
    {
        return (float) max(0, $this->list_price - $this->final_price);
    }

    public function getDiscountPercentageAttribute(): float
    {
        if ($this->list_price <= 0) {
            return 0;
        }

        return (float) (($this->discount_amount / $this->list_price) * 100);
    }

    public function getIsInStockAttribute(): bool
    {
        return $this->total_stock > 0;
    }

    public function getIsLowStockAttribute(): bool
    {
        // Stock lives per-variant; at product level we compare the
        // aggregated total against the global inventory default.
        $threshold = (int) setting('inventory', 'default_low_stock_threshold', 5);

        return $this->total_stock > 0
            && $this->total_stock <= $threshold;
    }

    public function getIsOutOfStockAttribute(): bool
    {
        return $this->total_stock <= 0;
    }

    public function getHasDiscountAttribute(): bool
    {
        return $this->discount_amount > 0;
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        $variant = $this->relationLoaded('defaultVariant')
            ? $this->defaultVariant
            : $this->defaultVariant()->first();

        $variant ??= $this->variants()->active()->orderBy('id')->first();

        return $variant?->thumbnail_url;
    }

    public function getStockStatusAttribute(): string
    {
        if ($this->is_out_of_stock) {
            return 'Out of Stock';
        }
        if ($this->is_low_stock) {
            return 'Low Stock';
        }

        return 'In Stock';
    }

    public function getHasVariantsAttribute(): bool
    {
        // "Real" variants = more than just the auto-created default one,
        // i.e. the product actually has option values attached. The count is
        // cached in products.variant_count by refreshPriceAndStockCache(), so
        // a listing page does not run one query per card; the query below only
        // covers callers that selected a partial column list.
        if (! array_key_exists('variant_count', $this->getAttributes())) {
            return $this->variants()->whereHas('optionValues')->exists();
        }

        return (int) $this->variant_count > 0;
    }

    public function getPriceRangeLabelAttribute(): string
    {
        if ((float) $this->min_price === (float) $this->max_price) {
            return money($this->min_price);
        }

        return money($this->min_price).' – '.money($this->max_price);
    }

    /**
     * The cheapest and dearest prices a customer can pay — each active
     * variant after its own discount. Rows the price cache has not seen yet
     * fall back to the list bounds.
     *
     * @return array{0: float, 1: float}
     */
    private function payablePriceBounds(): array
    {
        $min = (float) $this->min_final_price;
        $max = (float) $this->max_final_price;

        return $max > 0 ? [$min, $max] : [(float) $this->min_price, (float) $this->max_price];
    }

    /**
     * The one price rule for storefront cards: print what the product costs,
     * and "From" the entry price when its variants cost different amounts.
     * The listing, the related rail and the home columns all use this, so a
     * product cannot show one price in a grid and another beside it.
     *
     * The "From" number is the same min_final_price the shop sorts and filters
     * on, so the card agrees with where the product appears in a sorted list.
     */
    public function getPayablePriceLabelAttribute(): string
    {
        [$min, $max] = $this->payablePriceBounds();

        return $min === $max ? money($min) : 'From '.money($min);
    }

    /**
     * The list price the struck figure shows: the entry variant's price before
     * its discount. It belongs to the same variant the "From" number comes
     * from, so the two figures describe one configuration. A whole range is
     * never struck through, because a discount on one variant would read as a
     * reduction of all of them.
     */
    public function getListEntryPriceLabelAttribute(): string
    {
        return money($this->entryListPrice());
    }

    /**
     * True when the buyable entry configuration is on offer, i.e. when a struck
     * list price beside the "From" price actually means something.
     */
    public function getPriceRangeDiscountedAttribute(): bool
    {
        [$min] = $this->payablePriceBounds();

        return $min < $this->entryListPrice();
    }

    /**
     * The size of the entry variant's reduction, for the percent badge. The
     * badge sits beside the struck price, so it must describe the same
     * variant. The default variant's discount contradicted the sticker
     * whenever the cheapest buyable configuration was a different variant.
     */
    public function getEntryDiscountPercentageAttribute(): float
    {
        $list = $this->entryListPrice();

        if ($list <= 0) {
            return 0;
        }

        [$min] = $this->payablePriceBounds();

        return (float) (max(0, $list - $min) / $list * 100);
    }

    /**
     * The entry variant's list price. Rows written before the column existed
     * fall back to the product minimum, which is what they used to strike.
     */
    private function entryListPrice(): float
    {
        $list = (float) $this->entry_list_price;

        return $list > 0 ? $list : (float) $this->min_price;
    }

    /**
     * Human-readable reason why this product cannot be deleted.
     * Returns null if the product is safe to delete.
     */
    public function getDeletionBlockReasonAttribute(): ?string
    {
        if (
            Schema::hasTable('order_items') &&
            DB::table('order_items')->where('product_id', $this->id)->exists()
        ) {
            return 'This product has existing order history and cannot be deleted.';
        }

        if (
            Schema::hasTable('cart_items') &&
            DB::table('cart_items')
                ->whereIn('product_variant_id', $this->variants()->select('id'))
                ->exists()
        ) {
            return 'This product is currently in customer carts and cannot be deleted.';
        }

        return null;
    }

    /**
     * Recalculates min_price/max_price/total_stock from active variants, and
     * variant_count from the variants that carry option values — active or not,
     * which is the set has_variants means.
     * Call this after any variant create/update/delete.
     */
    public function refreshPriceAndStockCache(): void
    {
        $variants = $this->variants()->active()->get();

        // The prices a customer can actually pay: every active variant's own
        // final price. Only a variant with stock can be bought, so only those
        // set the entry price the shop sorts and advertises — a sold-out
        // ৳500 variant must not put "From ৳500" on a product whose cheapest
        // buyable configuration costs ৳900. A product with nothing in stock
        // keeps its cheapest price, so its sold-out card still shows one.
        $buyable = $variants->filter(fn ($variant) => (int) $variant->stock_quantity > 0);
        $priced = $buyable->isNotEmpty() ? $buyable : $variants;

        $entry = $priced->sortBy(fn ($variant) => (float) $variant->final_price)->first();

        // Derived state, never mass-assigned from a form: forceFill so the
        // count is written even though it stays out of $fillable.
        $this->forceFill([
            'min_price' => $variants->min('price') ?? 0,
            'max_price' => $variants->max('price') ?? 0,
            'min_final_price' => $entry?->final_price ?? 0,
            'max_final_price' => $priced->max(fn ($variant) => (float) $variant->final_price) ?? 0,
            'entry_list_price' => $entry?->price ?? 0,
            'total_stock' => $variants->sum('stock_quantity'),
            'variant_count' => $this->variants()->whereHas('optionValues')->count(),
        ])->save();
    }

    /**
     * Distinct color-variant swatches for the listing card hover effect.
     * One entry per distinct "Color" option value, using that variant's
     * thumbnail + price. Products without a Color option return an empty collection.
     */
    public function getColorSwatchOptionsAttribute(): Collection
    {
        return $this->variants
            ->filter(fn ($v) => $v->is_active)
            ->map(function ($v) {
                $colorValue = $v->optionValues->first(
                    fn ($ov) => $ov->option && strtolower($ov->option->name) === 'color'
                );

                if (! $colorValue) {
                    return null;
                }

                return [
                    'value_id' => $colorValue->id,
                    'swatch' => $colorValue->swatch,
                    'label' => $colorValue->value,
                    'thumbnail_url' => $v->thumbnail_url,
                    'price' => (float) $v->price,
                    'final_price' => (float) $v->final_price,
                ];
            })
            ->filter()
            ->unique('value_id')
            ->values();
    }

    // ─────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────

    public function hasTag(string $tagName): bool
    {
        return $this->tags()->where('name', $tagName)->exists();
    }

    public function canDelete(): bool
    {
        return is_null($this->deletion_block_reason);
    }

    // ─────────────────────────────────────────────
    // SCOPES (unchanged — omitted here for brevity, keep as-is)
    // ─────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true)->where('is_active', true);
    }

    public function scopeInStock($query)
    {
        return $query->where('total_stock', '>', 0);
    }

    public function scopeOutOfStock($query)
    {
        return $query->where('total_stock', '<=', 0);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopeByBrand($query, $brandId)
    {
        return $query->where('brand_id', $brandId);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('short_description', 'like', "%{$search}%");
        });
    }

    /**
     * Matches products whose payable price range overlaps the chosen one, so a
     * shopper filtering 450–600 gets the item that costs 500 after a discount,
     * not the one that is listed at 500 but costs 800.
     */
    public function scopePriceRange($query, $min, $max)
    {
        return $query->where(function ($q) use ($min, $max) {
            $q->whereBetween('min_final_price', [$min, $max])
                ->orWhereBetween('max_final_price', [$min, $max])
                ->orWhere(function ($q2) use ($min, $max) {
                    $q2->where('min_final_price', '<=', $min)->where('max_final_price', '>=', $max);
                });
        });
    }

    public function scopeNewest($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    public function scopePopular($query)
    {
        return $query->orderBy('total_sales', 'desc');
    }

    /**
     * Highest rated first. Unrated products are left out — a product nobody has
     * reviewed has no rating to rank — and ties break on the number of reviews
     * and then on recency, so the order is stable between requests.
     */
    public function scopeTopRated($query)
    {
        return $query->where('review_count', '>', 0)
            ->orderBy('average_rating', 'desc')
            ->orderBy('review_count', 'desc')
            ->orderBy('created_at', 'desc');
    }
}
