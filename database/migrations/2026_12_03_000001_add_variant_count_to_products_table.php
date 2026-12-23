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
            // Number of variants that carry option values — i.e. "real"
            // variants, not the single default one every simple product has.
            // Maintained by Product::refreshPriceAndStockCache() so listing
            // pages can answer Product::has_variants without a query per card.
            $table->unsignedInteger('variant_count')->default(0)->after('total_stock');
        });

        // Backfill: one pass over the catalogue, counting each product's
        // variants that have at least one option value. Soft-deleted
        // variants are excluded, matching the old whereHas() query.
        DB::table('products')->update([
            'variant_count' => DB::raw(
                '(SELECT COUNT(*) FROM product_variants pv
                  WHERE pv.product_id = products.id
                    AND pv.deleted_at IS NULL
                    AND EXISTS (
                        SELECT 1 FROM product_variant_option_values pvov
                        WHERE pvov.product_variant_id = pv.id
                    ))'
            ),
        ]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('variant_count');
        });
    }
};
