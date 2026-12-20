<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\DistributorResource;
use App\Filament\Resources\OnboardingSubmissionResource;
use App\Models\Distributor;
use App\Models\OnboardingSubmission;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SuperAdminStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $pendingSubmissions = OnboardingSubmission::where('status', OnboardingSubmission::STATUS_PENDING)->count();
        $totalSubmissions = OnboardingSubmission::count();
        $activeDistributors = Distributor::where('status', Distributor::STATUS_ACTIVE)->count();
        $totalDistributors = Distributor::count();

        return [
            Stat::make('Pending Submissions', (string) $pendingSubmissions)
                ->description('Awaiting Super Admin review')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning')
                ->url(OnboardingSubmissionResource::getUrl('index')),

            Stat::make('Total Submissions', (string) $totalSubmissions)
                ->description('From /request-platform form')
                ->descriptionIcon('heroicon-m-inbox-arrow-down')
                ->color('info')
                ->url(OnboardingSubmissionResource::getUrl('index')),

            Stat::make('Active Distributors', (string) $activeDistributors)
                ->description('Live wholesale accounts')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success')
                ->url(DistributorResource::getUrl('index')),

            Stat::make('Total Distributors', (string) $totalDistributors)
                ->description('Approved & onboarded')
                ->descriptionIcon('heroicon-m-building-storefront')
                ->color('primary')
                ->url(DistributorResource::getUrl('index')),
        ];
    }
}
