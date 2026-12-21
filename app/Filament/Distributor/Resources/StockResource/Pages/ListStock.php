<?php

namespace App\Filament\Distributor\Resources\StockResource\Pages;

use App\Filament\Distributor\Resources\StockResource;
use Filament\Resources\Pages\ListRecords;

class ListStock extends ListRecords
{
    protected static string $resource = StockResource::class;

    public function getTitle(): string
    {
        return 'Stock Overview';
    }

    public function getSubheading(): ?string
    {
        return 'Click any product to inspect its batch-wise (GRN-wise) stock breakdown.';
    }
}
