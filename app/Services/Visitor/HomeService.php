<?php

namespace App\Services\Visitor;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Offer;
use App\Models\Product;

class HomeService
{
    public function getBanners(string $position, int $limit = 5)
    {
        return Banner::currentlyValid()
            ->ofPosition($position)
            ->ordered()
            ->limit($limit)
            ->get();
    }

    public function getFeaturedProducts(int $limit = 8)
    {
        return Product::active()
            ->inStock()
            ->newest()
            ->with([
                'category',
                'brand',
                'primaryImage',
                'defaultVariant',
                'variants' => fn ($v) => $v->active(),
                'variants.optionValues.option',
            ])
            ->limit($limit)
            ->get();
    }

    public function getNewArrivals(int $limit = 8)
    {
        return Product::active()
            ->inStock()
            ->newest()
            ->with([
                'category',
                'brand',
                'primaryImage',
                'defaultVariant',
                'variants' => fn ($v) => $v->active(),
                'variants.optionValues.option',
            ])
            ->limit($limit)
            ->get();
    }

    public function getTopCategories(int $limit = 4)
    {
        return Category::active()
            ->parentOnly()
            ->ordered()
            ->withCount(['products' => fn ($q) => $q->active()->inStock()])
            ->limit($limit)
            ->get();
    }

    public function getTopRatedProducts(int $limit = 6)
    {
        return Product::active()
            ->inStock()
            ->topRated()
            ->with([
                'category',
                'brand',
                'primaryImage',
                'defaultVariant',
                'variants' => fn ($v) => $v->active(),
                'variants.optionValues.option',
            ])
            ->limit($limit)
            ->get();
    }

    public function getFeatureItems(int $limit = 2)
    {
        return Product::active()
            ->inStock()
            ->featured()
            ->newest()
            ->with([
                'category',
                'brand',
                'primaryImage',
                'defaultVariant',
                'variants' => fn ($v) => $v->active(),
                'variants.optionValues.option',
            ])
            ->limit($limit)
            ->get();
    }

    /**
     * @param  list<int>  $excludeProductIds  products already shown above the
     *                                        section, so the columns do not
     *                                        repeat each other
     */
    public function getLimitedTimeOffers(int $limit = 2, array $excludeProductIds = [])
    {
        return Product::active()
            ->inStock()
            ->when($excludeProductIds !== [], fn ($query) => $query->whereNotIn('id', $excludeProductIds))
            ->whereHas('defaultVariant', fn ($variant) => $variant
                ->whereNotNull('discount_type')
                ->whereNotNull('discount_value'))
            ->newest()
            ->with([
                'category',
                'brand',
                'primaryImage',
                'defaultVariant',
                'variants' => fn ($v) => $v->active(),
                'variants.optionValues.option',
            ])
            ->limit($limit)
            ->get();
    }

    public function getOfferList()
    {
        return Offer::with('category')
            ->currentlyValid()
            ->ordered()
            ->get();
    }
}
