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
            // The list price of the variant that sets min_final_price. The
            // struck figure on a card must belong to the same variant as the
            // "From" number beside it, otherwise a sold-out cheap variant can
            // strike a price the buyable entry variant never had.
            // Maintained by Product::refreshPriceAndStockCache().
            $table->decimal('entry_list_price', 12, 2)->default(0)->after('max_final_price');
        });

        // Backfill: the list price of the cheapest variant that has stock,
        // falling back to the product's own minimum for sold-out products.
        DB::table('products')->orderBy('id')->chunkById(200, function ($products) {
            foreach ($products as $product) {
                $entry = DB::table('product_variants')
                    ->where('product_id', $product->id)
                    ->where('is_active', 1)
                    ->whereNull('deleted_at')
                    ->where('stock_quantity', '>', 0)
                    ->selectRaw("price, (CASE
                        WHEN discount_type = 'percentage' AND discount_value > 0
                            THEN price - (price * discount_value / 100)
                        WHEN discount_type IS NOT NULL AND discount_value > 0
                            THEN (CASE WHEN price - discount_value < 0 THEN 0 ELSE price - discount_value END)
                        ELSE price
                    END) AS final_price")
                    ->orderBy('final_price')
                    ->orderBy('price')
                    ->first();

                DB::table('products')->where('id', $product->id)->update([
                    'entry_list_price' => $entry->price ?? $product->min_price,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('entry_list_price');
        });
    }
};
