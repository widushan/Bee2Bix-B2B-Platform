<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $today = Carbon::today();

        // Product-based realistic expiry offsets (in days from today) so all alert tiers
        // (<= 1 week, <= 2 weeks, <= 1 month, <= 2 months, and safe) are immediately visible.
        $resolveExpiry = function (?string $productName, ?string $receivedDate) use ($today): string {
            $name = strtolower(trim((string) $productName));

            $days = match (true) {
                str_contains($name, 'egb') => 5,                      // <= 1 Week
                str_contains($name, 'munchee') || str_contains($name, 'biscuit') => 11, // <= 2 Weeks
                str_contains($name, 'rice white nadu') => 19,         // <= 1 Month
                str_contains($name, 'lemonade') => 23,                // <= 1 Month
                str_contains($name, 'dhal') => 48,                    // <= 2 Months
                str_contains($name, 'araliya') || str_contains($name, 'rice') => 55, // <= 2 Months
                str_contains($name, 'hacks') || str_contains($name, 'toffee') => 120, // Safe
                str_contains($name, 'shampoo') || str_contains($name, 'lifebuoy') => 195, // Safe
                str_contains($name, 'panadol') => 270,                // Safe
                str_contains($name, 'camphor') => 330,                // Safe
                default => 90,                                        // Safe fallback
            };

            return $today->copy()->addDays($days)->toDateString();
        };

        // 1. Backfill Distributor stock_batches (and sync their parent grn_items)
        $distBatches = DB::table('stock_batches')
            ->leftJoin('products', 'products.id', '=', 'stock_batches.product_id')
            ->whereNull('stock_batches.expiry_date')
            ->select([
                'stock_batches.id',
                'stock_batches.grn_item_id',
                'stock_batches.received_date',
                'products.name as product_name',
            ])
            ->get();

        foreach ($distBatches as $batch) {
            $expDate = $resolveExpiry($batch->product_name, $batch->received_date);

            DB::table('stock_batches')
                ->where('id', $batch->id)
                ->update(['expiry_date' => $expDate]);

            if ($batch->grn_item_id) {
                DB::table('grn_items')
                    ->where('id', $batch->grn_item_id)
                    ->whereNull('expiry_date')
                    ->update(['expiry_date' => $expDate]);
            }
        }

        // 2. Backfill any remaining grn_items with null expiry_date
        $nullGrnItems = DB::table('grn_items')
            ->leftJoin('products', 'products.id', '=', 'grn_items.product_id')
            ->whereNull('grn_items.expiry_date')
            ->select(['grn_items.id', 'products.name as product_name'])
            ->get();

        foreach ($nullGrnItems as $item) {
            DB::table('grn_items')
                ->where('id', $item->id)
                ->update(['expiry_date' => $resolveExpiry($item->product_name, null)]);
        }

        // 3. Backfill Shop Owner shop_stock_batches (matching Distributor batch dates)
        $shopBatches = DB::table('shop_stock_batches')
            ->leftJoin('shop_products', 'shop_products.id', '=', 'shop_stock_batches.shop_product_id')
            ->whereNull('shop_stock_batches.expiry_date')
            ->select([
                'shop_stock_batches.id',
                'shop_stock_batches.received_date',
                'shop_products.name as product_name',
            ])
            ->get();

        foreach ($shopBatches as $batch) {
            DB::table('shop_stock_batches')
                ->where('id', $batch->id)
                ->update(['expiry_date' => $resolveExpiry($batch->product_name, $batch->received_date)]);
        }
    }

    public function down(): void
    {
        // Non-destructive data backfill migration
    }
};
