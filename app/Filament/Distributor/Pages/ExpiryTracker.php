<?php

namespace App\Filament\Distributor\Pages;

use App\Models\StockBatch;
use App\Support\BarcodeNormalizer;
use App\Support\DistributorContext;
use App\Support\ExpiryTrackerHelper;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use UnitEnum;

class ExpiryTracker extends Page
{
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-clock';

    protected static string | UnitEnum | null $navigationGroup = 'Stock Management';

    protected static ?string $navigationLabel = 'Expiry Tracker';

    protected static ?string $title = 'Batch Expiry Tracker';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'expiry-tracker';

    protected string $view = 'filament.distributor.pages.expiry-tracker';

    #[Url(as: 'q')]
    public string $searchQuery = '';

    #[Url(as: 'bucket')]
    public string $bucket = 'expiring';

    public bool $includeDepleted = false;

    public ?int $editingBatchId = null;
    public string $editingBatchLabel = '';
    public ?string $editingExpiryDate = null;

    public static function canAccess(): bool
    {
        return DistributorContext::isDistributorOwner() || DistributorContext::isSalesRep();
    }

    public static function getNavigationBadge(): ?string
    {
        $distributorId = DistributorContext::id();
        if (! $distributorId) {
            return null;
        }

        $count = StockBatch::query()
            ->where('distributor_id', $distributorId)
            ->where('remaining_quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', today()->addDays(60)->toDateString())
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        $distributorId = DistributorContext::id();
        if (! $distributorId) {
            return null;
        }

        $hasCritical = StockBatch::query()
            ->where('distributor_id', $distributorId)
            ->where('remaining_quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', today()->addDays(7)->toDateString())
            ->exists();

        return $hasCritical ? 'danger' : 'warning';
    }

    public function setBucket(string $bucket): void
    {
        $this->bucket = $bucket;
    }

    public function applyScannedSearch(string $rawCode): void
    {
        $cleaned = BarcodeNormalizer::clean($rawCode) ?? trim($rawCode);
        $this->searchQuery = $cleaned;
        // When scanning a specific product, show ALL its batches so every expiry date is visible
        if ($cleaned !== '' && $this->bucket !== 'all') {
            $this->bucket = 'all';
        }
    }

    public function clearSearch(): void
    {
        $this->searchQuery = '';
    }

    public function openEditExpiry(int $batchId): void
    {
        if (! DistributorContext::isDistributorOwner()) {
            return;
        }

        $distributorId = DistributorContext::id();
        $batch = StockBatch::query()
            ->where('distributor_id', $distributorId)
            ->with('product:id,name')
            ->find($batchId);

        if (! $batch) {
            return;
        }

        $this->editingBatchId = $batch->id;
        $this->editingBatchLabel = ($batch->product?->name ?? 'Product') . ' • ' . $batch->grn_invoice_no;
        $this->editingExpiryDate = $batch->expiry_date?->toDateString();
    }

    public function closeEditExpiry(): void
    {
        $this->editingBatchId = null;
        $this->editingBatchLabel = '';
        $this->editingExpiryDate = null;
    }

    public function saveEditExpiry(): void
    {
        if (! DistributorContext::isDistributorOwner() || ! $this->editingBatchId) {
            return;
        }

        $distributorId = DistributorContext::id();
        $batch = StockBatch::query()
            ->where('distributor_id', $distributorId)
            ->find($this->editingBatchId);

        if (! $batch) {
            $this->closeEditExpiry();

            return;
        }

        $date = filled($this->editingExpiryDate) ? $this->editingExpiryDate : null;
        $batch->update(['expiry_date' => $date]);

        if ($batch->grn_item_id) {
            $batch->grnItem()->update(['expiry_date' => $date]);
        }

        $this->closeEditExpiry();

        Notification::make()
            ->title('Batch Expiry Date Updated')
            ->body($date ? "Expiry date set to {$date}." : 'Expiry date cleared.')
            ->success()
            ->send();
    }

    /**
     * @return array{summary: array<string, mixed>, rows: Collection<int, array<string, mixed>>, total_in_stock_batches: int}
     */
    public function getTrackerData(): array
    {
        $distributorId = (int) DistributorContext::id();
        $summary = ExpiryTrackerHelper::summarizeDistributorBatches($distributorId);

        $totalInStockBatches = StockBatch::query()
            ->where('distributor_id', $distributorId)
            ->where('remaining_quantity', '>', 0)
            ->count();

        $query = StockBatch::query()
            ->where('distributor_id', $distributorId)
            ->with(['product:id,name,product_code,barcode', 'supplier:id,name']);

        if (! $this->includeDepleted) {
            $query->where('remaining_quantity', '>', 0);
        }

        $raw = trim($this->searchQuery);
        if ($raw !== '') {
            $cleaned = BarcodeNormalizer::clean($raw) ?? '';
            $candidates = BarcodeNormalizer::candidates($raw);
            $like = '%' . $raw . '%';

            $query->where(function (Builder $sub) use ($like, $cleaned, $candidates): void {
                $sub->where('grn_invoice_no', 'like', $like)
                    ->orWhereHas('product', function (Builder $pq) use ($like, $cleaned, $candidates): void {
                        $pq->where('name', 'like', $like)
                            ->orWhere('product_code', 'like', $like)
                            ->orWhere('barcode', 'like', $like);

                        if ($cleaned !== '') {
                            $cleanedLike = '%' . $cleaned . '%';
                            $pq->orWhere('barcode', 'like', $cleanedLike)
                                ->orWhere('product_code', 'like', $cleanedLike);
                        }

                        if (count($candidates) > 0) {
                            $pq->orWhereIn('barcode', $candidates);
                        }
                    });
            });
        }

        $today = today()->toDateString();
        $in7 = today()->addDays(7)->toDateString();
        $in8 = today()->addDays(8)->toDateString();
        $in14 = today()->addDays(14)->toDateString();
        $in15 = today()->addDays(15)->toDateString();
        $in30 = today()->addDays(30)->toDateString();
        $in31 = today()->addDays(31)->toDateString();
        $in60 = today()->addDays(60)->toDateString();

        match ($this->bucket) {
            'expiring' => $query->whereNotNull('expiry_date')->whereDate('expiry_date', '<=', $in60),
            ExpiryTrackerHelper::BUCKET_EXPIRED => $query->whereNotNull('expiry_date')->whereDate('expiry_date', '<', $today),
            ExpiryTrackerHelper::BUCKET_1_WEEK => $query->whereNotNull('expiry_date')->whereDate('expiry_date', '>=', $today)->whereDate('expiry_date', '<=', $in7),
            ExpiryTrackerHelper::BUCKET_2_WEEKS => $query->whereNotNull('expiry_date')->whereDate('expiry_date', '>=', $in8)->whereDate('expiry_date', '<=', $in14),
            ExpiryTrackerHelper::BUCKET_1_MONTH => $query->whereNotNull('expiry_date')->whereDate('expiry_date', '>=', $in15)->whereDate('expiry_date', '<=', $in30),
            ExpiryTrackerHelper::BUCKET_2_MONTHS => $query->whereNotNull('expiry_date')->whereDate('expiry_date', '>=', $in31)->whereDate('expiry_date', '<=', $in60),
            ExpiryTrackerHelper::BUCKET_SAFE => $query->whereNotNull('expiry_date')->whereDate('expiry_date', '>', $in60),
            ExpiryTrackerHelper::BUCKET_NONE => $query->whereNull('expiry_date'),
            default => null,
        };

        $rows = $query
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->limit(250)
            ->get()
            ->map(function (StockBatch $batch): array {
                $info = ExpiryTrackerHelper::classify($batch->expiry_date);
                $rem = (float) $batch->remaining_quantity;
                $cost = (float) $batch->unit_cost;

                return [
                    'id' => $batch->id,
                    'product_id' => $batch->product_id,
                    'grn_id' => $batch->grn_id,
                    'product_name' => $batch->product?->name ?? 'Product',
                    'product_code' => $batch->product?->product_code,
                    'barcode' => $batch->product?->barcode,
                    'grn_invoice_no' => $batch->grn_invoice_no,
                    'supplier_name' => $batch->supplier?->name ?? '—',
                    'received_date' => $batch->received_date?->format('M d, Y') ?? '—',
                    'expiry_date' => $batch->expiry_date?->format('M d, Y'),
                    'expiry_date_iso' => $batch->expiry_date?->toDateString(),
                    'received_quantity' => (float) $batch->received_quantity,
                    'remaining_quantity' => $rem,
                    'unit_cost' => $cost,
                    'remaining_value' => round($rem * $cost, 2),
                    'bucket' => $info['bucket'],
                    'days_left' => $info['days_left'],
                    'status_label' => $info['label'],
                    'short_label' => $info['short_label'],
                ];
            });

        return [
            'summary' => $summary,
            'rows' => $rows,
            'total_in_stock_batches' => $totalInStockBatches,
        ];
    }
}
