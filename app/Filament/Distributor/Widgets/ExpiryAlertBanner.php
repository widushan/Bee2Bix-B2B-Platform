<?php

namespace App\Filament\Distributor\Widgets;

use App\Filament\Distributor\Pages\ExpiryTracker;
use App\Support\DistributorContext;
use App\Support\ExpiryTrackerHelper;
use Filament\Widgets\Widget;

class ExpiryAlertBanner extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 0;

    protected int | string | array $columnSpan = 'full';

    protected string $view = 'filament.distributor.widgets.expiry-alert-banner';

    public static function canView(): bool
    {
        if (! DistributorContext::isDistributorOwner() && ! DistributorContext::isSalesRep()) {
            return false;
        }

        $distributorId = (int) DistributorContext::id();
        if (! $distributorId) {
            return false;
        }

        $summary = ExpiryTrackerHelper::summarizeDistributorBatches($distributorId);

        return ($summary['total_alert_count'] ?? 0) > 0;
    }

    public function getExpiryData(): array
    {
        $distributorId = (int) DistributorContext::id();

        return [
            'summary' => ExpiryTrackerHelper::summarizeDistributorBatches($distributorId),
            'tracker_url' => ExpiryTracker::getUrl(),
        ];
    }
}
