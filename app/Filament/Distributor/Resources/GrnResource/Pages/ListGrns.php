<?php

namespace App\Filament\Distributor\Resources\GrnResource\Pages;

use App\Filament\Distributor\Resources\GrnResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGrns extends ListRecords
{
    protected static string $resource = GrnResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('New Direct GRN')
                ->icon('heroicon-o-plus'),
        ];
    }
}
