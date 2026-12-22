<?php

namespace App\Filament\Distributor\Pages;

use App\Models\Grn;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shop;
use App\Models\StockBatch;
use App\Support\DistributorContext;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class Reports extends Page
{
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string | UnitEnum | null $navigationGroup = 'Analytics';

    protected static ?string $navigationLabel = 'Reports';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.distributor.pages.reports';

    public static function canAccess(): bool
    {
        return DistributorContext::isDistributorOwner();
    }

    public function getSummaryMetrics(): array
    {
        $distributorId = DistributorContext::id();

        $totalSales = (float) Order::where('distributor_id', $distributorId)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->sum('total_amount');

        $todaySales = (float) Order::where('distributor_id', $distributorId)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereDate('created_at', today())
            ->sum('total_amount');

        $outstandingCredit = (float) Shop::where('distributor_id', $distributorId)
            ->sum('credit_balance');

        $stockValuation = (float) StockBatch::where('distributor_id', $distributorId)
            ->selectRaw('COALESCE(SUM(unit_cost * remaining_quantity), 0) as total')
            ->value('total');

        $supplierPayables = (float) Grn::where('distributor_id', $distributorId)
            ->where('payment_status', '!=', Grn::PAYMENT_PAID)
            ->selectRaw('COALESCE(SUM(CASE WHEN total_amount > paid_amount THEN total_amount - paid_amount ELSE 0 END), 0) as total')
            ->value('total');

        return [
            'today_sales' => $todaySales,
            'total_sales' => $totalSales,
            'outstanding_credit' => $outstandingCredit,
            'supplier_payables' => $supplierPayables,
            'stock_valuation' => $stockValuation,
        ];
    }

    public function getUnpaidSupplierGrns(): Collection
    {
        return Grn::forCurrentDistributor()
            ->with('supplier')
            ->where('total_amount', '>', 0)
            ->where('payment_status', '!=', Grn::PAYMENT_PAID)
            ->orderByDesc('received_date')
            ->limit(15)
            ->get();
    }

    public function getTopProducts(): Collection
    {
        $distributorId = DistributorContext::id();

        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.distributor_id', $distributorId)
            ->where('orders.status', '!=', Order::STATUS_CANCELLED)
            ->select(
                'order_items.product_name',
                DB::raw('SUM(order_items.quantity) as total_qty'),
                DB::raw('SUM(order_items.line_total) as total_revenue')
            )
            ->groupBy('order_items.product_name')
            ->orderByDesc('total_revenue')
            ->limit(10)
            ->get();
    }

    public function getOutstandingCreditShops(): Collection
    {
        return Shop::forCurrentDistributor()
            ->orderByDesc('credit_balance')
            ->limit(15)
            ->get();
    }

    public function getLowStockProducts(): Collection
    {
        return Product::forCurrentDistributor()
            ->with('measurement')
            ->whereColumn('stock_quantity', '<=', 'reorder_level')
            ->orderBy('stock_quantity')
            ->limit(15)
            ->get();
    }
}
