<?php

namespace App\Filament\Distributor\Pages;

use App\Filament\Distributor\Resources\GrnResource;
use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class DirectGrn extends Page
{
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-bolt';

    protected static string | UnitEnum | null $navigationGroup = 'Stock Management';

    protected static ?string $navigationLabel = 'Direct GRN';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'direct-grn';

    protected string $view = 'filament.distributor.pages.redirect-placeholder';

    public function mount(): void
    {
        $this->redirect(GrnResource::getUrl('create', ['type' => 'direct']));
    }
}
