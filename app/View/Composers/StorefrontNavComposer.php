<?php

namespace App\View\Composers;

use App\Models\Category;
use Illuminate\View\View;

/**
 * Feeds the storefront navigation (the header mega menu, the mobile menu and the
 * home page category sidebar) from the catalog instead of the theme's demo
 * category tree, which linked to static .html pages that do not exist.
 */
class StorefrontNavComposer
{
    public function compose(View $view): void
    {
        $view->with('navCategories', Category::active()
            ->parentOnly()
            ->ordered()
            ->withCount(['products' => fn ($query) => $query->active()->inStock()])
            ->with(['activeChildren' => fn ($query) => $query
                ->withCount(['products' => fn ($products) => $products->active()->inStock()]),
            ])
            ->get());
    }
}
