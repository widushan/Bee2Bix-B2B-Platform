<?php

namespace App\Services;

use App\Models\ShopProduct;
use App\Models\ShopSale;
use App\Models\ShopSaleItem;
use App\Models\ShopStockBatch;
use App\Models\ShopStockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ShopPosService
{
    /**
     * Create a POS customer sale, deduct shelf stock FIFO across shop_stock_batches,
     * compute exact FIFO Cost of Goods Sold & Gross Profit, and log stock movements.
     *
     * @param  array{
     *   customer_name?: ?string,
     *   customer_phone?: ?string,
     *   payment_method: string,
     *   discount_amount?: float,
     *   amount_tendered?: float,
     *   notes?: ?string,
     *   items: array<int, array{
     *     shop_product_id: int,
     *     quantity: float,
     *     unit_price: float,
     *     discount_amount?: float
     *   }>
     * }  $payload
     */
    public function createSale(User $user, array $payload): ShopSale
    {
        return DB::transaction(function () use ($user, $payload): ShopSale {
            $billNumber = ShopSale::generateBillNumber($user->id);

            $subtotal = 0.0;
            $itemDiscountTotal = 0.0;
            $costTotal = 0.0;
            $linePayloads = [];

            // Pre-validate quantities across duplicate lines for the same product
            $requestedByProduct = [];
            foreach ($payload['items'] as $row) {
                $pid = (int) $row['shop_product_id'];
                $requestedByProduct[$pid] = ($requestedByProduct[$pid] ?? 0.0) + round((float) $row['quantity'], 2);
            }

            /** @var array<int, ShopProduct> $lockedProducts */
            $lockedProducts = [];
            foreach ($requestedByProduct as $pid => $totalQtyNeeded) {
                $shopProduct = ShopProduct::where('user_id', $user->id)
                    ->lockForUpdate()
                    ->find($pid);

                if (! $shopProduct) {
                    throw new RuntimeException('One or more selected products do not exist in your shop stock.');
                }

                $available = round((float) $shopProduct->batches()->sum('remaining_quantity'), 2);
                if ($available + 0.0001 < $totalQtyNeeded) {
                    throw new RuntimeException(
                        "Insufficient shelf stock for {$shopProduct->name}. Available: "
                        . rtrim(rtrim(number_format($available, 2, '.', ''), '0'), '.') . ' units.'
                    );
                }

                $lockedProducts[$pid] = $shopProduct;
            }

            foreach ($payload['items'] as $row) {
                $pid = (int) $row['shop_product_id'];
                $shopProduct = $lockedProducts[$pid];

                $qty = round((float) $row['quantity'], 2);
                $unitPrice = round(max(0, (float) $row['unit_price']), 2);
                $lineDiscount = round(max(0, (float) ($row['discount_amount'] ?? 0)), 2);

                $grossLine = round($qty * $unitPrice, 2);
                $lineDiscount = min($lineDiscount, $grossLine);
                $lineTotal = round($grossLine - $lineDiscount, 2);

                // Deduct FIFO and calculate exact batch cost for this line
                $lineCost = $this->deductFifoAndComputeCost($shopProduct, $qty);
                $avgUnitCost = $qty > 0 ? round($lineCost / $qty, 2) : (float) $shopProduct->last_buying_cost;
                $lineProfit = round($lineTotal - $lineCost, 2);

                $subtotal += $grossLine;
                $itemDiscountTotal += $lineDiscount;
                $costTotal += $lineCost;

                $linePayloads[] = [
                    'shop_product_id' => $shopProduct->id,
                    'product_code' => $shopProduct->product_code,
                    'barcode' => $shopProduct->barcode,
                    'product_name' => $shopProduct->name,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'unit_cost' => $avgUnitCost,
                    'discount_amount' => $lineDiscount,
                    'line_total' => $lineTotal,
                    'line_cost' => $lineCost,
                    'line_profit' => $lineProfit,
                ];

                ShopStockMovement::create([
                    'user_id' => $user->id,
                    'shop_product_id' => $shopProduct->id,
                    'type' => ShopStockMovement::TYPE_SALE,
                    'quantity_change' => -$qty,
                    'unit_price' => $unitPrice,
                    'reference' => $billNumber,
                    'notes' => 'POS Bill ' . $billNumber
                        . (filled($payload['customer_name'] ?? null) ? ' — ' . trim((string) $payload['customer_name']) : ''),
                ]);
            }

            foreach ($lockedProducts as $sp) {
                $sp->syncStockFromBatches();
            }

            $billExtraDiscount = round(max(0, (float) ($payload['discount_amount'] ?? 0)), 2);
            $afterItemDiscount = round($subtotal - $itemDiscountTotal, 2);
            $billExtraDiscount = min($billExtraDiscount, $afterItemDiscount);

            $totalDiscount = round($itemDiscountTotal + $billExtraDiscount, 2);
            $totalAmount = round(max(0, $subtotal - $totalDiscount), 2);
            $costTotal = round($costTotal, 2);
            $profitTotal = round($totalAmount - $costTotal, 2);

            $paymentMethod = $payload['payment_method'];
            $amountTendered = isset($payload['amount_tendered']) && $payload['amount_tendered'] !== ''
                ? round(max(0, (float) $payload['amount_tendered']), 2)
                : ($paymentMethod === ShopSale::METHOD_CREDIT ? 0.0 : $totalAmount);

            $changeAmount = $paymentMethod === ShopSale::METHOD_CASH
                ? round(max(0, $amountTendered - $totalAmount), 2)
                : 0.0;

            $sale = ShopSale::create([
                'user_id' => $user->id,
                'bill_number' => $billNumber,
                'customer_name' => filled($payload['customer_name'] ?? null) ? trim((string) $payload['customer_name']) : null,
                'customer_phone' => filled($payload['customer_phone'] ?? null) ? trim((string) $payload['customer_phone']) : null,
                'payment_method' => $paymentMethod,
                'subtotal' => round($subtotal, 2),
                'discount_amount' => $totalDiscount,
                'total_amount' => $totalAmount,
                'cost_total' => $costTotal,
                'profit_total' => $profitTotal,
                'amount_tendered' => $amountTendered,
                'change_amount' => $changeAmount,
                'status' => ShopSale::STATUS_COMPLETED,
                'notes' => filled($payload['notes'] ?? null) ? trim((string) $payload['notes']) : null,
                'sold_at' => now(),
            ]);

            foreach ($linePayloads as $line) {
                ShopSaleItem::create([
                    'shop_sale_id' => $sale->id,
                    ...$line,
                ]);
            }

            return $sale->load('items');
        });
    }

    /**
     * Void / refund a completed POS bill and optionally restock returned units into shelf stock.
     */
    public function voidSale(User $user, ShopSale $sale, bool $restock = true, ?string $reason = null): ShopSale
    {
        if ($sale->user_id !== $user->id) {
            throw new RuntimeException('Unauthorized access to this POS bill.');
        }

        if ($sale->status === ShopSale::STATUS_VOIDED) {
            throw new RuntimeException('This bill has already been voided.');
        }

        return DB::transaction(function () use ($user, $sale, $restock, $reason): ShopSale {
            $sale->load('items');

            if ($restock) {
                foreach ($sale->items as $item) {
                    if (! $item->shop_product_id) {
                        continue;
                    }

                    $shopProduct = ShopProduct::where('user_id', $user->id)
                        ->lockForUpdate()
                        ->find($item->shop_product_id);

                    if (! $shopProduct) {
                        continue;
                    }

                    ShopStockBatch::create([
                        'user_id' => $user->id,
                        'shop_product_id' => $shopProduct->id,
                        'distributor_id' => null,
                        'order_id' => null,
                        'order_item_id' => null,
                        'order_number' => 'REFUND-' . $sale->bill_number,
                        'distributor_name' => 'Customer Refund Restock',
                        'received_quantity' => (float) $item->quantity,
                        'remaining_quantity' => (float) $item->quantity,
                        'unit_cost' => (float) $item->unit_cost,
                        'received_date' => now()->toDateString(),
                    ]);

                    ShopStockMovement::create([
                        'user_id' => $user->id,
                        'shop_product_id' => $shopProduct->id,
                        'type' => ShopStockMovement::TYPE_STOCK_IN,
                        'quantity_change' => (float) $item->quantity,
                        'unit_price' => (float) $item->unit_cost,
                        'reference' => $sale->bill_number,
                        'notes' => 'Void/Refund restock for ' . $sale->bill_number . ($reason ? " ({$reason})" : ''),
                    ]);

                    $shopProduct->syncStockFromBatches();
                }
            }

            $voidNote = trim(implode(' | ', array_filter([
                $sale->notes,
                'VOIDED: ' . ($reason ?: 'Customer refund / bill cancelled') . ($restock ? ' (Restocked)' : ''),
            ])));

            $sale->update([
                'status' => ShopSale::STATUS_VOIDED,
                'notes' => $voidNote,
            ]);

            return $sale->fresh('items');
        });
    }

    private function deductFifoAndComputeCost(ShopProduct $shopProduct, float $qtyNeeded): float
    {
        $remaining = $qtyNeeded;
        $totalCost = 0.0;

        $batches = $shopProduct->batches()
            ->where('remaining_quantity', '>', 0)
            ->orderBy('received_date')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $available = (float) $batch->remaining_quantity;
            $take = min($available, $remaining);

            $batch->update([
                'remaining_quantity' => round($available - $take, 2),
            ]);

            $totalCost += $take * (float) $batch->unit_cost;
            $remaining = round($remaining - $take, 2);
        }

        if ($remaining > 0.0001) {
            throw new RuntimeException("Insufficient batch stock available for {$shopProduct->name}.");
        }

        return round($totalCost, 2);
    }
}
