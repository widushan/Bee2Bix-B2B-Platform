<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShopProduct extends Model
{
    protected $fillable = [
        'user_id',
        'barcode',
        'name',
        'category_name',
        'brand_name',
        'size_with_dimension',
        'image',
        'stock_quantity',
        'retail_price',
        'last_buying_cost',
        'low_stock_alert',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'stock_quantity' => 'decimal:2',
            'retail_price' => 'decimal:2',
            'last_buying_cost' => 'decimal:2',
            'low_stock_alert' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function links(): HasMany
    {
        return $this->hasMany(ShopProductLink::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(ShopStockBatch::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(ShopStockMovement::class);
    }

    public function syncStockFromBatches(): void
    {
        $total = (float) $this->batches()->sum('remaining_quantity');
        $this->update(['stock_quantity' => round(max(0, $total), 2)]);
    }
}
