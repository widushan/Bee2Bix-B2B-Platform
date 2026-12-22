<?php

namespace App\Filament\Distributor\Widgets;

use App\Filament\Distributor\Resources\OrderResource;
use App\Filament\Distributor\Resources\ShopPaymentResource;
use App\Filament\Distributor\Resources\ShopResource;
use App\Filament\Distributor\Resources\StockResource;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopPayment;
use App\Support\DistributorContext;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DistributorStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        if (DistributorContext::isSalesRep()) {
            $repId = DistributorContext::currentSalesRep()?->id ?? 0;

            $outForDelivery = Order::forCurrentDistributor()
                ->where('sales_rep_id', $repId)
                ->where('status', Order::STATUS_OUT_FOR_DELIVERY)
                ->count();

            $deliveredCount = Order::forCurrentDistributor()
                ->where('sales_rep_id', $repId)
                ->where('status', Order::STATUS_DELIVERED)
                ->count();

            $pendingPayments = ShopPayment::forCurrentDistributor()
                ->where('status', ShopPayment::STATUS_PENDING)
                ->count();

            $lowStock = Product::forCurrentDistributor()
                ->whereColumn('stock_quantity', '<=', 'reorder_level')
                ->count();

            return [
                Stat::make('Out for Delivery', (string) $outForDelivery)
                    ->description('Assigned orders awaiting OTP')
                    ->descriptionIcon('heroicon-m-truck')
                    ->color($outForDelivery > 0 ? 'warning' : 'success')
                    ->url(OrderResource::getUrl('index')),

                Stat::make('Delivered Orders', (string) $deliveredCount)
                    ->description('Completed deliveries by you')
                    ->descriptionIcon('heroicon-m-check-badge')
                    ->color('success')
                    ->url(OrderResource::getUrl('index')),

                Stat::make('Pending Payments', (string) $pendingPayments)
                    ->description('Awaiting verification & approval')
                    ->descriptionIcon('heroicon-m-banknotes')
                    ->color($pendingPayments > 0 ? 'warning' : 'info')
                    ->url(ShopPaymentResource::getUrl('index')),

                Stat::make('Low Stock Items', (string) $lowStock)
                    ->description('Check warehouse stock levels')
                    ->descriptionIcon('heroicon-m-archive-box')
                    ->color($lowStock > 0 ? 'danger' : 'success')
                    ->url(StockResource::getUrl('index')),
            ];
        }

        $newOrders = Order::forCurrentDistributor()->where('status', Order::STATUS_PENDING)->count();
        $lowStock = Product::forCurrentDistributor()
            ->whereColumn('stock_quantity', '<=', 'reorder_level')
            ->count();
        $totalShops = Shop::forCurrentDistributor()->where('status', Shop::STATUS_APPROVED)->count();
        $outstandingCredit = (float) Shop::forCurrentDistributor()->sum('credit_balance');
        $pendingSlips = ShopPayment::forCurrentDistributor()->where('status', ShopPayment::STATUS_PENDING)->count();

        return [
            Stat::make('New Orders', (string) $newOrders)
                ->description('Awaiting acceptance')
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color($newOrders > 0 ? 'warning' : 'success')
                ->url(OrderResource::getUrl('index')),

            Stat::make('Low Stock Products', (string) $lowStock)
                ->description('At or below reorder level')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($lowStock > 0 ? 'danger' : 'success')
                ->url(StockResource::getUrl('index')),

            Stat::make('Active Shops', (string) $totalShops)
                ->description('Approved retail buyers')
                ->descriptionIcon('heroicon-m-building-storefront')
                ->color('info')
                ->url(ShopResource::getUrl('index')),

            Stat::make('Outstanding Credit', 'LKR ' . number_format($outstandingCredit, 2))
                ->description($pendingSlips > 0 ? "{$pendingSlips} bank slip(s) pending review" : 'Across all retail shops')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color($outstandingCredit > 0 ? 'warning' : 'primary')
                ->url(ShopResource::getUrl('index')),
        ];
    }
}
