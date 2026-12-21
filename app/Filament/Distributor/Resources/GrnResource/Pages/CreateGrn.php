<?php

namespace App\Filament\Distributor\Resources\GrnResource\Pages;

use App\Filament\Distributor\Resources\GrnResource;
use App\Models\Grn;
use App\Models\PurchaseOrder;
use App\Services\InventoryService;
use App\Support\DistributorContext;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateGrn extends CreateRecord
{
    protected static string $resource = GrnResource::class;

    public function getTitle(): string
    {
        return request()->filled('purchase_order_id')
            ? 'Create GRN from Purchase Order'
            : 'Direct GRN';
    }

    protected function fillForm(): void
    {
        parent::fillForm();

        $poId = request()->integer('purchase_order_id');
        if ($poId > 0) {
            $po = PurchaseOrder::forCurrentDistributor()
                ->with('items.product.measurement')
                ->find($poId);

            if ($po) {
                $this->form->fill([
                    'type' => Grn::TYPE_PURCHASE_ORDER,
                    'grn_invoice_no' => Grn::generateInvoiceNo((int) DistributorContext::id()),
                    'purchase_order_id' => $po->id,
                    'purchase_invoice_no' => $po->purchase_invoice_no,
                    'supplier_id' => $po->supplier_id,
                    'received_date' => now()->toDateString(),
                    'items' => $po->items->map(fn ($item) => [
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
                    ])->all(),
                ]);
            }
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['type'] = filled($data['purchase_order_id'] ?? null)
            ? Grn::TYPE_PURCHASE_ORDER
            : Grn::TYPE_DIRECT;

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var Grn $grn */
        $grn = $this->record;

        app(InventoryService::class)->finalizeGrn($grn);

        Notification::make()
            ->title('GRN Recorded & Stock Updated')
            ->body("GRN {$grn->grn_invoice_no} created batch stock entries and updated product quantities.")
            ->success()
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
