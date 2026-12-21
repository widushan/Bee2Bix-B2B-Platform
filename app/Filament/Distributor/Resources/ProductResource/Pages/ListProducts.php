<?php

namespace App\Filament\Distributor\Resources\ProductResource\Pages;

use App\Filament\Distributor\Resources\ProductResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Add Product')
                ->icon('heroicon-o-plus'),
        ];
    }
}
