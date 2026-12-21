<?php

namespace App\Filament\Distributor\Resources;

use App\Filament\Distributor\Resources\GrnResource\Pages;
use App\Models\Grn;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Support\DistributorContext;
use App\Support\ProductLookupHelper;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class GrnResource extends DistributorResourceBase
{
    protected static ?string $model = Grn::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-document-check';

    protected static string | UnitEnum | null $navigationGroup = 'Stock Management';

    protected static ?string $navigationLabel = 'GRNs';

    protected static ?string $modelLabel = 'GRN';

    protected static ?string $pluralModelLabel = 'GRNs';

    protected static ?string $slug = 'grns';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('GRN Header Details')
                    ->columns(3)
                    ->schema([
                        Hidden::make('type')
                            ->default(Grn::TYPE_DIRECT),

                        TextInput::make('grn_invoice_no')
                            ->label('GRN Invoice No')
                            ->required()
                            ->maxLength(60)
                            ->default(fn (): string => Grn::generateInvoiceNo((int) DistributorContext::id())),

                        TextInput::make('purchase_invoice_no')
                            ->label('Purchase Invoice No')
                            ->maxLength(60)
                            ->placeholder('Supplier / PO Invoice No'),

                        DatePicker::make('received_date')
                            ->label('Received Date')
                            ->default(now())
                            ->required(),

                        Select::make('purchase_order_id')
                            ->label('Load from Purchase Order (Optional)')
                            ->options(fn () => PurchaseOrder::forCurrentDistributor()
                                ->where('status', PurchaseOrder::STATUS_PENDING)
                                ->with('supplier')
                                ->latest()
                                ->get()
                                ->mapWithKeys(fn (PurchaseOrder $po) => [
                                    $po->id => "{$po->purchase_invoice_no} — {$po->supplier?->name}",
                                ]))
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set): void {
                                if (blank($state)) {
                                    $set('type', Grn::TYPE_DIRECT);

                                    return;
                                }

                                $po = PurchaseOrder::forCurrentDistributor()
                                    ->with('items.product.measurement')
                                    ->find($state);

                                if (! $po) {
                                    return;
                                }

                                $set('type', Grn::TYPE_PURCHASE_ORDER);
                                $set('supplier_id', $po->supplier_id);
                                $set('purchase_invoice_no', $po->purchase_invoice_no);
                                $set('items', $po->items->map(fn ($item) => [
                                    'product_id' => $item->product_id,
                                    'barcode' => $item->barcode,
                                    'product_code' => $item->product_code,
                                    'product_name' => $item->product_name,
                                    'product_size' => $item->product_size,
                                    'measurement_label' => $item->measurement_label,
                                    'unit_price' => 0,
                                    'quantity' => (float) $item->ordered_quantity,
                                    'total_price' => 0,
                                    'expiry_date' => null,
                                ])->all());
                            }),

                        Select::make('supplier_id')
                            ->label('Select Supplier')
                            ->relationship(
                                name: 'supplier',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query) => $query->forCurrentDistributor()->where('is_active', true)->orderBy('name'),
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpan(2),

                        Textarea::make('notes')
                            ->label('Notes')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Received Products & Pricing')
                    ->description('Enter Barcode or Product Code to load product details, then enter Price Per Unit and Quantity. Stock updates automatically on save.')
                    ->schema([
                        Repeater::make('items')
                            ->relationship()
                            ->label('GRN Line Items')
                            ->addActionLabel('+ Add Received Product')
                            ->minItems(1)
                            ->columns(12)
                            ->schema([
                                TextInput::make('barcode')
                                    ->label('Barcode')
                                    ->placeholder('Barcode')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (?string $state, Set $set) => ProductLookupHelper::fillByBarcode($state, $set))
                                    ->columnSpan(4),

                                TextInput::make('product_code')
                                    ->label('Product Code')
                                    ->placeholder('Product Code')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (?string $state, Set $set) => ProductLookupHelper::fillByProductCode($state, $set))
                                    ->columnSpan(4),

                                Select::make('product_id')
                                    ->label('Product')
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
                                    ->columnSpan(4),

                                TextInput::make('product_name')
                                    ->label('Product Name')
                                    ->required()
                                    ->readOnly()
                                    ->columnSpan(5),

                                TextInput::make('product_size')
                                    ->label('Product Size')
                                    ->readOnly()
                                    ->columnSpan(2),

                                TextInput::make('measurement_label')
                                    ->label('Dimension')
                                    ->readOnly()
                                    ->columnSpan(2),

                                DatePicker::make('expiry_date')
                                    ->label('Expiry Date')
                                    ->columnSpan(3),

                                TextInput::make('unit_price')
                                    ->label('Price Per Unit (LKR)')
                                    ->numeric()
                                    ->prefix('LKR')
                                    ->minValue(0)
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                        $qty = (float) ($get('quantity') ?? 0);
                                        $set('total_price', round((float) $state * $qty, 2));
                                    })
                                    ->columnSpan(4),

                                TextInput::make('quantity')
                                    ->label('Quantity')
                                    ->numeric()
                                    ->minValue(0.01)
                                    ->default(1)
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                        $unitPrice = (float) ($get('unit_price') ?? 0);
                                        $set('total_price', round($unitPrice * (float) $state, 2));
                                    })
                                    ->columnSpan(4),

                                TextInput::make('total_price')
                                    ->label('Total Price (LKR)')
                                    ->numeric()
                                    ->prefix('LKR')
                                    ->readOnly()
                                    ->default(0)
                                    ->columnSpan(4),
                            ]),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('GRN Summary')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('grn_invoice_no')->label('GRN Invoice No')->badge()->color('primary'),
                        TextEntry::make('purchase_invoice_no')->label('Purchase Invoice No')->placeholder('—'),
                        TextEntry::make('type')
                            ->label('Source')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => $state === Grn::TYPE_PURCHASE_ORDER ? 'Purchase Order' : 'Direct GRN')
                            ->color(fn (string $state): string => $state === Grn::TYPE_PURCHASE_ORDER ? 'info' : 'warning'),
                        TextEntry::make('received_date')->label('Received Date')->date('M d, Y'),
                        TextEntry::make('supplier.name')->label('Supplier')->weight('bold')->columnSpan(2),
                        TextEntry::make('total_amount')->label('Total Amount')->money('LKR')->weight('bold')->columnSpan(2),
                        TextEntry::make('notes')->placeholder('No notes')->columnSpanFull(),
                    ]),

                Section::make('Received Stock Items (GRN Batch Lines)')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            ->columns(6)
                            ->schema([
                                TextEntry::make('product_name')->label('Product Name')->weight('bold')->columnSpan(2),
                                TextEntry::make('product_size')->label('Size')->placeholder('—'),
                                TextEntry::make('unit_price')->label('Unit Price')->money('LKR'),
                                TextEntry::make('quantity')->label('Qty'),
                                TextEntry::make('total_price')->label('Total Price')->money('LKR')->weight('bold'),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('grn_invoice_no')
                    ->label('GRN Invoice No')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === Grn::TYPE_PURCHASE_ORDER ? 'PO GRN' : 'Direct GRN')
                    ->color(fn (string $state): string => $state === Grn::TYPE_PURCHASE_ORDER ? 'info' : 'warning')
                    ->sortable(),

                Tables\Columns\TextColumn::make('purchase_invoice_no')
                    ->label('PO Invoice No')
                    ->placeholder('—')
                    ->searchable(),

                Tables\Columns\TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('items_count')
                    ->label('Items')
                    ->counts('items')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Total Amount')
                    ->money('LKR')
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('received_date')
                    ->label('Received Date')
                    ->date('M d, Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options([
                        Grn::TYPE_PURCHASE_ORDER => 'Purchase Order GRN',
                        Grn::TYPE_DIRECT => 'Direct GRN',
                    ]),
            ])
            ->recordActions([
                ViewAction::make()->color('gray'),
            ])
            ->emptyStateHeading('No GRNs recorded yet')
            ->emptyStateDescription('Receive goods via a Purchase Order or Direct GRN to automatically update batch-wise stock.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGrns::route('/'),
            'create' => Pages\CreateGrn::route('/create'),
            'view' => Pages\ViewGrn::route('/{record}'),
        ];
    }
}
