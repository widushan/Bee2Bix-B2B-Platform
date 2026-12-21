<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Support\DistributorContext;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DistributorExportController extends Controller
{
    public function invoice(Request $request, Order $order): View
    {
        $distributor = DistributorContext::current();

        abort_unless($distributor && $order->distributor_id === $distributor->id, 403);

        $order->load(['shop', 'salesRep', 'items.product.measurement', 'distributor']);

        return view('distributor.invoice', [
            'order' => $order,
            'distributor' => $distributor,
        ]);
    }

    public function exportReport(Request $request, string $type): StreamedResponse
    {
        $distributor = DistributorContext::current();
        abort_unless($distributor !== null, 403);

        $filename = "bee2bix-{$type}-" . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($type, $distributor): void {
            $handle = fopen('php://output', 'w');

            if ($type === 'outstanding-credit') {
                fputcsv($handle, ['Shop Name', 'Owner Name', 'Contact No', 'Location', 'Credit Limit (LKR)', 'Outstanding Credit (LKR)', 'Available Credit (LKR)', 'Status']);
                Shop::where('distributor_id', $distributor->id)
                    ->orderByDesc('credit_balance')
                    ->get()
                    ->each(function (Shop $shop) use ($handle): void {
                        fputcsv($handle, [
                            $shop->shop_name,
                            $shop->owner_name,
                            $shop->contact_no,
                            $shop->location,
                            $shop->credit_limit,
                            $shop->credit_balance,
                            $shop->available_credit,
                            ucfirst($shop->status),
                        ]);
                    });
            } elseif ($type === 'stock') {
                fputcsv($handle, ['Product Name', 'Product Code', 'Barcode', 'Category', 'Size / Dim', 'Stock Qty', 'Reorder Level', 'Wholesale Price (LKR)']);
                Product::where('distributor_id', $distributor->id)
                    ->with(['category', 'measurement'])
                    ->orderBy('name')
                    ->get()
                    ->each(function (Product $p) use ($handle): void {
                        fputcsv($handle, [
                            $p->name,
                            $p->product_code,
                            $p->barcode,
                            $p->category?->name,
                            $p->size_with_dimension,
                            $p->stock_quantity,
                            $p->reorder_level,
                            $p->wholesale_price,
                        ]);
                    });
            } else {
                fputcsv($handle, ['Order No', 'Invoice No', 'Shop', 'Payment Method', 'Payment Status', 'Order Status', 'Total (LKR)', 'Date']);
                Order::where('distributor_id', $distributor->id)
                    ->with('shop')
                    ->latest()
                    ->get()
                    ->each(function (Order $order) use ($handle): void {
                        fputcsv($handle, [
                            $order->order_number,
                            $order->invoice_number,
                            $order->shop?->shop_name,
                            strtoupper($order->payment_method),
                            ucfirst($order->payment_status),
                            ucfirst(str_replace('_', ' ', $order->status)),
                            $order->total_amount,
                            $order->created_at?->format('Y-m-d H:i'),
                        ]);
                    });
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
