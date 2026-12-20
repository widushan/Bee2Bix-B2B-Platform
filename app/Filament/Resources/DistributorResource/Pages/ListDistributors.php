<?php

namespace App\Filament\Resources\DistributorResource\Pages;

use App\Filament\Resources\DistributorResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDistributors extends ListRecords
{
    protected static string $resource = DistributorResource::class;

    public function getTitle(): string
    {
        return 'Distributors';
    }

    public function getSubheading(): ?string
    {
        return 'Approved and manually onboarded wholesale distributors across Bee2Bix.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Add Distributor')
                ->icon('heroicon-o-plus'),
        ];
    }
}
