<?php

namespace App\Filament\Distributor\Resources\StockResource\RelationManagers;

use App\Filament\Distributor\Resources\GrnResource;
use App\Models\StockBatch;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class StockBatchesRelationManager extends RelationManager
{
    protected static string $relationship = 'stockBatches';

    protected static ?string $title = 'Batch-Wise Stock (GRN History)';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('received_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('grn_invoice_no')
                    ->label('GRN Invoice No')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->placeholder('—')
                    ->sortable(),

                Tables\Columns\TextColumn::make('received_date')
                    ->label('Received Date')
                    ->date('M d, Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('expiry_date')
                    ->label('Expiry Date')
                    ->date('M d, Y')
                    ->placeholder('—')
                    ->sortable(),

                Tables\Columns\TextColumn::make('unit_cost')
                    ->label('Unit Cost')
                    ->money('LKR')
                    ->sortable(),

                Tables\Columns\TextColumn::make('received_quantity')
                    ->label('Received Qty')
                    ->formatStateUsing(fn ($state): string => rtrim(rtrim(number_format((float) $state, 2), '0'), '.')),

                Tables\Columns\TextColumn::make('remaining_quantity')
                    ->label('Remaining Qty')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => rtrim(rtrim(number_format((float) $state, 2), '0'), '.'))
                    ->color(fn (StockBatch $record): string => (float) $record->remaining_quantity > 0 ? 'success' : 'gray')
                    ->sortable(),

                Tables\Columns\TextColumn::make('batch_value')
                    ->label('Remaining Value')
                    ->state(fn (StockBatch $record): float => round((float) $record->unit_cost * (float) $record->remaining_quantity, 2))
                    ->money('LKR')
                    ->weight('bold'),
            ])
            ->recordActions([
                Action::make('viewGrn')
                    ->label('View GRN')
                    ->icon('heroicon-o-document-text')
                    ->url(fn (StockBatch $record): string => GrnResource::getUrl('view', ['record' => $record->grn_id])),
            ])
            ->emptyStateHeading('No GRN batches for this product yet')
            ->emptyStateDescription('Record a Purchase Order GRN or Direct GRN for this product to see GRN-wise stock batches here.');
    }
}
