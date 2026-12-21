<?php

namespace App\Filament\Distributor\Resources;

use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Builder;

abstract class DistributorResourceBase extends Resource
{
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->forCurrentDistributor();
    }
}
