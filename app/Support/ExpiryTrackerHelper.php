<?php

namespace App\Support;

use App\Models\ShopStockBatch;
use App\Models\StockBatch;
use Carbon\Carbon;
use Carbon\CarbonInterface;

final class ExpiryTrackerHelper
{
    public const BUCKET_EXPIRED = 'expired';
    public const BUCKET_1_WEEK = '1_week';
    public const BUCKET_2_WEEKS = '2_weeks';
    public const BUCKET_1_MONTH = '1_month';
    public const BUCKET_2_MONTHS = '2_months';
    public const BUCKET_SAFE = 'safe';
    public const BUCKET_NONE = 'none';

    /**
     * Classify an expiry date relative to today into alert tiers:
     * expired (<0d), 1_week (0..7d), 2_weeks (8..14d), 1_month (15..30d), 2_months (31..60d), safe (>60d).
     *
     * @return array{bucket: string, days_left: ?int, label: string, short_label: string, color: string}
     */
    public static function classify(?CarbonInterface $expiryDate, ?CarbonInterface $referenceDate = null): array
    {
        if (! $expiryDate) {
            return [
                'bucket' => self::BUCKET_NONE,
                'days_left' => null,
                'label' => 'No Expiry Set',
                'short_label' => 'No Expiry',
                'color' => 'gray',
            ];
        }

        $today = ($referenceDate ? Carbon::instance($referenceDate) : today())->startOfDay();
        $exp = Carbon::instance($expiryDate)->startOfDay();
        $daysLeft = (int) $today->diffInDays($exp, false);

        if ($daysLeft < 0) {
            $ago = abs($daysLeft);

            return [
                'bucket' => self::BUCKET_EXPIRED,
                'days_left' => $daysLeft,
                'label' => "Expired {$ago}d ago",
                'short_label' => 'Expired',
                'color' => 'danger',
            ];
        }

        if ($daysLeft === 0) {
            return [
                'bucket' => self::BUCKET_1_WEEK,
                'days_left' => 0,
                'label' => 'Expires Today!',
                'short_label' => '≤ 1 Week',
                'color' => 'danger',
            ];
        }

        if ($daysLeft <= 7) {
            return [
                'bucket' => self::BUCKET_1_WEEK,
                'days_left' => $daysLeft,
                'label' => "{$daysLeft}d left • Within 1 Week",
                'short_label' => '≤ 1 Week',
                'color' => 'danger',
            ];
        }

        if ($daysLeft <= 14) {
            return [
                'bucket' => self::BUCKET_2_WEEKS,
                'days_left' => $daysLeft,
                'label' => "{$daysLeft}d left • Within 2 Weeks",
                'short_label' => '≤ 2 Weeks',
                'color' => 'warning',
            ];
        }

        if ($daysLeft <= 30) {
            return [
                'bucket' => self::BUCKET_1_MONTH,
                'days_left' => $daysLeft,
                'label' => "{$daysLeft}d left • Within 1 Month",
                'short_label' => '≤ 1 Month',
                'color' => 'warning',
            ];
        }

        if ($daysLeft <= 60) {
            return [
                'bucket' => self::BUCKET_2_MONTHS,
                'days_left' => $daysLeft,
                'label' => "{$daysLeft}d left • Within 2 Months",
                'short_label' => '≤ 2 Months',
                'color' => 'info',
            ];
        }

        return [
            'bucket' => self::BUCKET_SAFE,
            'days_left' => $daysLeft,
            'label' => "{$daysLeft}d left • Safe",
            'short_label' => 'Safe',
            'color' => 'success',
        ];
    }

    public static function isAlertBucket(string $bucket): bool
    {
        return in_array($bucket, [
            self::BUCKET_EXPIRED,
            self::BUCKET_1_WEEK,
            self::BUCKET_2_WEEKS,
            self::BUCKET_1_MONTH,
            self::BUCKET_2_MONTHS,
        ], true);
    }

    /**
     * Build expiry alert summary for a Distributor's active (remaining_quantity > 0) stock batches.
     */
    public static function summarizeDistributorBatches(int $distributorId): array
    {
        $cutoff = today()->addDays(60)->toDateString();

        $batches = StockBatch::query()
            ->where('distributor_id', $distributorId)
            ->where('remaining_quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', $cutoff)
            ->with(['product:id,name,product_code,barcode', 'supplier:id,name'])
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->get();

        $counts = [
            self::BUCKET_EXPIRED => 0,
            self::BUCKET_1_WEEK => 0,
            self::BUCKET_2_WEEKS => 0,
            self::BUCKET_1_MONTH => 0,
            self::BUCKET_2_MONTHS => 0,
        ];
        $atRiskValue = 0.0;
        $urgent = [];

        foreach ($batches as $batch) {
            $info = self::classify($batch->expiry_date);
            $bucket = $info['bucket'];
            if (isset($counts[$bucket])) {
                $counts[$bucket]++;
            }

            $value = round((float) $batch->remaining_quantity * (float) $batch->unit_cost, 2);
            $atRiskValue += $value;

            if (count($urgent) < 6) {
                $urgent[] = [
                    'id' => $batch->id,
                    'product_id' => $batch->product_id,
                    'product_name' => $batch->product?->name ?? 'Product',
                    'product_code' => $batch->product?->product_code,
                    'barcode' => $batch->product?->barcode,
                    'grn_invoice_no' => $batch->grn_invoice_no,
                    'supplier_name' => $batch->supplier?->name,
                    'remaining_quantity' => (float) $batch->remaining_quantity,
                    'expiry_date' => $batch->expiry_date?->format('M d, Y'),
                    'expiry_date_iso' => $batch->expiry_date?->toDateString(),
                    'days_left' => $info['days_left'],
                    'bucket' => $bucket,
                    'label' => $info['label'],
                    'short_label' => $info['short_label'],
                    'at_risk_value' => $value,
                ];
            }
        }

        return [
            'expired_count' => $counts[self::BUCKET_EXPIRED],
            'within_1_week' => $counts[self::BUCKET_1_WEEK],
            'within_2_weeks' => $counts[self::BUCKET_2_WEEKS],
            'within_1_month' => $counts[self::BUCKET_1_MONTH],
            'within_2_months' => $counts[self::BUCKET_2_MONTHS],
            'total_alert_count' => array_sum($counts),
            'critical_count' => $counts[self::BUCKET_EXPIRED] + $counts[self::BUCKET_1_WEEK],
            'at_risk_value' => round($atRiskValue, 2),
            'urgent_batches' => $urgent,
        ];
    }

    /**
     * Build expiry alert summary for a Shop Owner's active (remaining_quantity > 0) shelf batches.
     */
    public static function summarizeShopBatches(int $userId): array
    {
        $cutoff = today()->addDays(60)->toDateString();

        $batches = ShopStockBatch::query()
            ->where('user_id', $userId)
            ->where('remaining_quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', $cutoff)
            ->with(['shopProduct:id,name,product_code,barcode,base_unit_label'])
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->get();

        $counts = [
            self::BUCKET_EXPIRED => 0,
            self::BUCKET_1_WEEK => 0,
            self::BUCKET_2_WEEKS => 0,
            self::BUCKET_1_MONTH => 0,
            self::BUCKET_2_MONTHS => 0,
        ];
        $atRiskValue = 0.0;
        $urgent = [];

        foreach ($batches as $batch) {
            $info = self::classify($batch->expiry_date);
            $bucket = $info['bucket'];
            if (isset($counts[$bucket])) {
                $counts[$bucket]++;
            }

            $value = round((float) $batch->remaining_quantity * (float) $batch->unit_cost, 2);
            $atRiskValue += $value;

            if (count($urgent) < 6) {
                $urgent[] = [
                    'id' => $batch->id,
                    'shop_product_id' => $batch->shop_product_id,
                    'product_name' => $batch->shopProduct?->name ?? 'Product',
                    'product_code' => $batch->shopProduct?->product_code,
                    'barcode' => $batch->shopProduct?->barcode,
                    'order_number' => $batch->order_number ?: 'MANUAL',
                    'distributor_name' => $batch->distributor_name ?: 'Manual Entry',
                    'remaining_quantity' => (float) $batch->remaining_quantity,
                    'expiry_date' => $batch->expiry_date?->format('M d, Y'),
                    'expiry_date_iso' => $batch->expiry_date?->toDateString(),
                    'days_left' => $info['days_left'],
                    'bucket' => $bucket,
                    'label' => $info['label'],
                    'short_label' => $info['short_label'],
                    'at_risk_value' => $value,
                ];
            }
        }

        return [
            'expired_count' => $counts[self::BUCKET_EXPIRED],
            'within_1_week' => $counts[self::BUCKET_1_WEEK],
            'within_2_weeks' => $counts[self::BUCKET_2_WEEKS],
            'within_1_month' => $counts[self::BUCKET_1_MONTH],
            'within_2_months' => $counts[self::BUCKET_2_MONTHS],
            'total_alert_count' => array_sum($counts),
            'critical_count' => $counts[self::BUCKET_EXPIRED] + $counts[self::BUCKET_1_WEEK],
            'at_risk_value' => round($atRiskValue, 2),
            'urgent_batches' => $urgent,
        ];
    }
}
