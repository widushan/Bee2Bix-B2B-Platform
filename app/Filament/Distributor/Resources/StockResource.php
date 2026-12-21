<?php

namespace App\Filament\Distributor\Resources;

use App\Filament\Distributor\Resources\StockResource\Pages;
use App\Filament\Distributor\Resources\StockResource\RelationManagers\StockBatchesRelationManager;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use UnitEnum;

class StockResource extends DistributorResourceBase
{
    protected static ?string $model = Product::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-archive-box';

    protected static string | UnitEnum | null $navigationGroup = 'Stock Management';

    protected static ?string $navigationLabel = 'Stock';

    protected static ?string $modelLabel = 'Product Stock';

    protected static ?string $pluralModelLabel = 'Stock Overview';

    protected static ?string $slug = 'stock';

    protected static ?int $navigationSort = 4;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Product Stock Summary')
                    ->columnSpanFull()
                    ->columns(4)
                    ->schema([
                        TextEntry::make('name')->label('Product Name')->weight('bold')->columnSpan(2),
                        TextEntry::make('product_code')->label('Product Code')->placeholder('—'),
                        TextEntry::make('barcode')->label('Barcode')->placeholder('—'),
                        TextEntry::make('category.name')->label('Category')->badge()->color('gray'),
                        TextEntry::make('size_with_dimension')->label('Size / Dimension')->placeholder('—'),
                        TextEntry::make('wholesale_price')->label('Wholesale Price')->money('LKR'),
                        TextEntry::make('stock_quantity')
                            ->label('Total Available Stock')
                            ->badge()
                            ->formatStateUsing(fn ($state): string => rtrim(rtrim(number_format((float) $state, 2, '.', ''), '0'), '.'))
                            ->color(fn (Product $record): string => match (true) {
                                (float) $record->stock_quantity <= 0 => 'danger',
                                (float) $record->stock_quantity <= (float) $record->reorder_level => 'warning',
                                default => 'success',
                            }),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->recordUrl(fn (Product $record): string => static::getUrl('view', ['record' => $record]))
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Product')
                    ->description(function (Product $record): string {
                        $ids = array_filter([
                            $record->product_code ? "Code: {$record->product_code}" : null,
                            $record->barcode ? "Barcode: {$record->barcode}" : null,
                        ]);

                        return implode(' • ', $ids);
                    })
                    ->searchable(['name', 'product_code', 'barcode'])
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('Category')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('size_with_dimension')
                    ->label('Size / Dim.')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('stock_batches_count')
                    ->label('GRN Batches')
                    ->counts('stockBatches')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('stock_quantity')
                    ->label('Total Stock')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => rtrim(rtrim(number_format((float) $state, 2), '0'), '.'))
                    ->color(fn (Product $record): string => match (true) {
                        (float) $record->stock_quantity <= 0 => 'danger',
                        (float) $record->stock_quantity <= (float) $record->reorder_level => 'warning',
                        default => 'success',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('wholesale_price')
                    ->label('Wholesale Price')
                    ->money('LKR')
                    ->sortable(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('View Batches')
                    ->icon('heroicon-o-squares-plus')
                    ->color('primary'),
            ])
            ->emptyStateHeading('No products to track stock for')
            ->emptyStateDescription('Add products and record GRNs to view live product stock and GRN-wise batches.');
    }

    public static function getRelations(): array
    {
        return [
            StockBatchesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStock::route('/'),
            'view' => Pages\ViewStock::route('/{record}'),
        ];
    }
}
