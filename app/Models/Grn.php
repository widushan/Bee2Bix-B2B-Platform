<?php

namespace App\Models;

use App\Models\Concerns\BelongsToDistributor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Grn extends Model
{
    use BelongsToDistributor;

    public const TYPE_PURCHASE_ORDER = 'purchase_order';
    public const TYPE_DIRECT = 'direct';

    protected $fillable = [
        'distributor_id',
        'supplier_id',
        'purchase_order_id',
        'grn_invoice_no',
        'purchase_invoice_no',
        'type',
        'received_date',
        'total_amount',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'received_date' => 'date',
            'total_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Grn $grn): void {
            if (blank($grn->grn_invoice_no)) {
                $grn->grn_invoice_no = self::generateInvoiceNo((int) $grn->distributor_id);
            }
            if (blank($grn->received_date)) {
                $grn->received_date = now()->toDateString();
            }
            if (blank($grn->created_by) && auth()->check()) {
                $grn->created_by = auth()->id();
            }
        });
    }

    public static function generateInvoiceNo(int $distributorId): string
    {
        $count = self::where('distributor_id', $distributorId)->count() + 1;
        $candidate = sprintf('GRN-%s-%04d', now()->format('Ym'), $count);

        while (self::where('distributor_id', $distributorId)->where('grn_invoice_no', $candidate)->exists()) {
            $candidate = 'GRN-' . strtoupper(Str::random(6));
        }

        return $candidate;
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(GrnItem::class);
    }

    public function stockBatches(): HasMany
    {
        return $this->hasMany(StockBatch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
