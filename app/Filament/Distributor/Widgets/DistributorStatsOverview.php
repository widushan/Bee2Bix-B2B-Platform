<?php

namespace App\Filament\Distributor\Widgets;

use App\Filament\Distributor\Resources\OrderResource;
use App\Filament\Distributor\Resources\ShopResource;
use App\Filament\Distributor\Resources\StockResource;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopPayment;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DistributorStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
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
