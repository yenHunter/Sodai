<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // The cheapest and dearest prices a customer can actually pay, i.e.
            // each active variant's price after its own discount. The shop page
            // sorts and filters on these instead of min_price/max_price, which
            // hold list prices and made a discounted product sort and filter by
            // a price nobody pays. Maintained by
            // Product::refreshPriceAndStockCache().
            $table->decimal('min_final_price', 12, 2)->default(0)->after('max_price');
            $table->decimal('max_final_price', 12, 2)->default(0)->after('min_final_price');
        });

        $finalPrice = "(CASE
            WHEN pv.discount_type = 'percentage' AND pv.discount_value > 0
                THEN pv.price - (pv.price * pv.discount_value / 100)
            WHEN pv.discount_type IS NOT NULL AND pv.discount_value > 0
                THEN (CASE WHEN pv.price - pv.discount_value < 0 THEN 0 ELSE pv.price - pv.discount_value END)
            ELSE pv.price
        END)";

        // Backfill in one pass, matching ProductVariant::final_price.
        DB::table('products')->update([
            'min_final_price' => DB::raw(
                "COALESCE((SELECT MIN($finalPrice) FROM product_variants pv
                      WHERE pv.product_id = products.id
                        AND pv.is_active = 1
                        AND pv.deleted_at IS NULL), 0)"
            ),
            'max_final_price' => DB::raw(
                "COALESCE((SELECT MAX($finalPrice) FROM product_variants pv
                      WHERE pv.product_id = products.id
                        AND pv.is_active = 1
                        AND pv.deleted_at IS NULL), 0)"
            ),
        ]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['min_final_price', 'max_final_price']);
        });
    }
};
