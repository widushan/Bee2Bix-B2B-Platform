<?php

namespace App\Filament\Distributor\Resources;

use App\Filament\Distributor\Resources\PurchaseOrderResource\Pages;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Support\DistributorContext;
use App\Support\ProductLookupHelper;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PurchaseOrderResource extends DistributorResourceBase
{
    protected static ?string $model = PurchaseOrder::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string | UnitEnum | null $navigationGroup = 'Stock Management';

    protected static ?string $navigationLabel = 'Purchase Orders';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Purchase Order Details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('purchase_invoice_no')
                            ->label('Purchase Invoice No')
                            ->required()
                            ->maxLength(60)
                            ->default(fn (): string => PurchaseOrder::generateInvoiceNo((int) DistributorContext::id())),

                        Select::make('supplier_id')
                            ->label('Select Supplier')
                            ->relationship(
                                name: 'supplier',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query) => $query->forCurrentDistributor()->where('is_active', true)->orderBy('name'),
                            )
                            ->searchable()
                            ->preload()
                            ->required(),

                        DatePicker::make('order_date')
                            ->label('Order Date')
                            ->default(now())
                            ->required(),

                        DatePicker::make('expected_date')
                            ->label('Expected Delivery Date'),

                        Textarea::make('notes')
                            ->label('Notes')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Select Products')
                    ->description('Enter a Barcode or Product Code (or pick from the Product dropdown) to auto-load Product Name, Size, and Dimension.')
                    ->schema([
                        Repeater::make('items')
                            ->relationship()
                            ->label('Order Line Items')
                            ->addActionLabel('+ Add Product Line')
                            ->minItems(1)
                            ->columns(6)
                            ->schema([
                                TextInput::make('barcode')
                                    ->label('Barcode (Optional)')
                                    ->placeholder('Scan or type barcode')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (?string $state, Set $set) => ProductLookupHelper::fillByBarcode($state, $set))
                                    ->columnSpan(2),

                                TextInput::make('product_code')
                                    ->label('Product Code (Optional)')
                                    ->placeholder('Type product code')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (?string $state, Set $set) => ProductLookupHelper::fillByProductCode($state, $set))
                                    ->columnSpan(2),

                                Select::make('product_id')
                                    ->label('Product Lookup')
                                    ->options(fn () => Product::forCurrentDistributor()
                                        ->orderBy('name')
                                        ->get()
                                        ->mapWithKeys(fn (Product $p) => [
                                            $p->id => trim("{$p->name}" . ($p->product_code ? " ({$p->product_code})" : '')),
                                        ]))
                                    ->searchable()
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(fn ($state, Set $set) => ProductLookupHelper::fillByProductId($state, $set))
                                    ->columnSpan(2),

                                TextInput::make('product_name')
                                    ->label('Product Name')
                                    ->required()
                                    ->readOnly()
                                    ->columnSpan(3),

                                TextInput::make('product_size')
                                    ->label('Product Size')
                                    ->readOnly()
                                    ->columnSpan(1),

                                TextInput::make('measurement_label')
                                    ->label('Dimension')
                                    ->readOnly()
                                    ->columnSpan(1),

                                TextInput::make('ordered_quantity')
                                    ->label('Order Qty')
                                    ->numeric()
                                    ->minValue(0.01)
                                    ->default(1)
                                    ->required()
                                    ->columnSpan(1),
                            ]),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Purchase Order Summary')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('purchase_invoice_no')->label('Purchase Invoice No')->badge()->color('primary'),
                        TextEntry::make('supplier.name')->label('Supplier')->weight('bold'),
                        TextEntry::make('order_date')->label('Order Date')->date('M d, Y'),
                        TextEntry::make('status')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => ucfirst($state))
                            ->color(fn (string $state): string => match ($state) {
                                PurchaseOrder::STATUS_RECEIVED => 'success',
                                PurchaseOrder::STATUS_CANCELLED => 'danger',
                                default => 'warning',
                            }),
                        TextEntry::make('notes')->columnSpanFull()->placeholder('No notes'),
                    ]),

                Section::make('Ordered Products')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            ->columns(6)
                            ->schema([
                                TextEntry::make('barcode')->label('Barcode')->placeholder('—'),
                                TextEntry::make('product_code')->label('Product Code')->placeholder('—'),
                                TextEntry::make('product_name')->label('Product Name')->weight('bold')->columnSpan(2),
                                TextEntry::make('product_size')->label('Size')->placeholder('—'),
                                TextEntry::make('measurement_label')->label('Dimension')->placeholder('—'),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('purchase_invoice_no')
                    ->label('Purchase Invoice No')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('items_count')
                    ->label('Products')
                    ->counts('items')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('order_date')
                    ->label('Order Date')
                    ->date('M d, Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        PurchaseOrder::STATUS_RECEIVED => 'success',
                        PurchaseOrder::STATUS_CANCELLED => 'danger',
                        default => 'warning',
                    })
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        PurchaseOrder::STATUS_PENDING => 'Pending',
                        PurchaseOrder::STATUS_RECEIVED => 'Received (GRN Created)',
                        PurchaseOrder::STATUS_CANCELLED => 'Cancelled',
                    ]),
            ])
            ->recordActions([
                Action::make('loadToGrn')
                    ->label('Create GRN')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->visible(fn (PurchaseOrder $record): bool => $record->status === PurchaseOrder::STATUS_PENDING)
                    ->url(fn (PurchaseOrder $record): string => GrnResource::getUrl('create', [
                        'purchase_order_id' => $record->id,
                    ])),

                ViewAction::make()->color('gray'),
                EditAction::make()
                    ->visible(fn (PurchaseOrder $record): bool => $record->status === PurchaseOrder::STATUS_PENDING),
                DeleteAction::make()
                    ->visible(fn (PurchaseOrder $record): bool => $record->status === PurchaseOrder::STATUS_PENDING),
            ])
            ->emptyStateHeading('No purchase orders yet')
            ->emptyStateDescription('Create a Purchase Order for your supplier, then load it directly into GRN once goods arrive.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPurchaseOrders::route('/'),
            'create' => Pages\CreatePurchaseOrder::route('/create'),
            'view' => Pages\ViewPurchaseOrder::route('/{record}'),
            'edit' => Pages\EditPurchaseOrder::route('/{record}/edit'),
        ];
    }
}
