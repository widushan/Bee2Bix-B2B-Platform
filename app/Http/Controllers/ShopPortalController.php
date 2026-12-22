<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Distributor;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Shop;
use App\Models\ShopPayment;
use App\Models\ShopReturn;
use App\Models\User;
use App\Services\InventoryService;
use App\Support\Bee2BixConstants;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShopPortalController extends Controller
{
    private function ensureShopOwner(Request $request): User
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user && $user->isShopOwner(), 403, 'Only shop owner accounts can access this portal.');

        return $user;
    }

    /**
     * @return Collection<int, Shop>
     */
    private function getUserShops(User $user): Collection
    {
        return Shop::query()
            ->with('distributor')
            ->where(function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->orWhere('email', strtolower($user->email));
            })
            ->whereHas('distributor', fn ($q) => $q->where('status', Distributor::STATUS_ACTIVE))
            ->orderByRaw("CASE WHEN status = 'approved' THEN 0 WHEN status = 'pending' THEN 1 ELSE 2 END")
            ->orderBy('created_at', 'desc')
            ->get();
    }

    private function publicUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        return Storage::disk('public')->exists($path)
            ? Storage::disk('public')->url($path)
            : null;
    }

    private function formatDistributorCard(Shop $shop): array
    {
        $distributor = $shop->distributor;

        return [
            'shop_id' => $shop->id,
            'distributor_id' => $distributor->id,
            'distributor_code' => $distributor->distributor_code,
            'business_name' => $distributor->business_name,
            'business_logo' => $this->publicUrl($distributor->business_logo),
            'industry' => $distributor->resolved_industry,
            'business_contact' => $distributor->business_contact,
            'business_email' => $distributor->business_email,
            'location_address' => $distributor->location_address,
            'shop_name' => $shop->shop_name,
            'shop_status' => $shop->status,
            'credit_limit' => (float) $shop->credit_limit,
            'credit_balance' => (float) $shop->credit_balance,
            'available_credit' => $shop->available_credit,
            'products_count' => Product::where('distributor_id', $distributor->id)
                ->where('is_active', true)
                ->count(),
            'in_stock_count' => Product::where('distributor_id', $distributor->id)
                ->where('is_active', true)
                ->where('stock_quantity', '>', 0)
                ->count(),
        ];
    }

    private function formatOrder(Order $order): array
    {
        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'invoice_number' => $order->invoice_number,
            'invoice_url' => filled($order->invoice_number)
                ? route('shop.orders.invoice', ['order' => $order->id])
                : null,
            'distributor_id' => $order->distributor_id,
            'distributor_name' => $order->distributor?->business_name ?? 'Distributor',
            'distributor_logo' => $this->publicUrl($order->distributor?->business_logo),
            'shop_id' => $order->shop_id,
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            'status' => $order->status,
            'subtotal' => (float) $order->subtotal,
            'discount_total' => (float) $order->discount_total,
            'total_amount' => (float) $order->total_amount,
            'delivery_otp' => $order->delivery_otp,
            'sales_rep_name' => $order->salesRep?->name,
            'sales_rep_phone' => $order->salesRep?->phone,
            'notes' => $order->notes,
            'created_at' => $order->created_at?->toIso8601String(),
            'created_at_human' => $order->created_at?->format('M d, Y h:i A'),
            'accepted_at' => $order->accepted_at?->format('M d, Y h:i A'),
            'ready_at' => $order->ready_at?->format('M d, Y h:i A'),
            'dispatched_at' => $order->dispatched_at?->format('M d, Y h:i A'),
            'delivered_at' => $order->delivered_at?->format('M d, Y h:i A'),
            'items' => $order->items->map(fn (OrderItem $item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'unit_price' => (float) $item->unit_price,
                'discount_percentage' => (float) $item->discount_percentage,
                'quantity' => (float) $item->quantity,
                'line_total' => (float) $item->line_total,
            ])->values()->all(),
        ];
    }

    public function overview(Request $request): JsonResponse
    {
        $user = $this->ensureShopOwner($request);
        $shops = $this->getUserShops($user);
        $shopIds = $shops->pluck('id')->all();

        $orders = Order::query()
            ->with(['distributor', 'salesRep', 'items'])
            ->whereIn('shop_id', $shopIds)
            ->latest()
            ->get();

        $activeStatuses = [
            Order::STATUS_PENDING,
            Order::STATUS_ACCEPTED,
            Order::STATUS_READY,
            Order::STATUS_OUT_FOR_DELIVERY,
        ];

        $outForDelivery = $orders->where('status', Order::STATUS_OUT_FOR_DELIVERY)->values();

        $pendingPaymentsCount = ShopPayment::whereIn('shop_id', $shopIds)
            ->where('status', ShopPayment::STATUS_PENDING)
            ->count();

        return response()->json([
            'ok' => true,
            'summary' => [
                'connected_distributors' => $shops->count(),
                'approved_distributors' => $shops->where('status', Shop::STATUS_APPROVED)->count(),
                'total_orders' => $orders->count(),
                'active_orders' => $orders->whereIn('status', $activeStatuses)->count(),
                'out_for_delivery_count' => $outForDelivery->count(),
                'total_credit_limit' => (float) $shops->sum('credit_limit'),
                'total_credit_used' => (float) $shops->sum('credit_balance'),
                'total_available_credit' => (float) $shops->sum(fn (Shop $s) => $s->available_credit),
                'pending_payments_count' => $pendingPaymentsCount,
            ],
            'distributors' => $shops->map(fn (Shop $s) => $this->formatDistributorCard($s))->values()->all(),
            'deliveries_today' => $outForDelivery->map(fn (Order $o) => $this->formatOrder($o))->values()->all(),
            'recent_orders' => $orders->take(6)->map(fn (Order $o) => $this->formatOrder($o))->values()->all(),
        ]);
    }

    public function catalog(Request $request, Distributor $distributor): JsonResponse
    {
        $user = $this->ensureShopOwner($request);
        $shop = $this->getUserShops($user)->firstWhere('distributor_id', $distributor->id);

        if (! $shop) {
            return response()->json([
                'ok' => false,
                'message' => 'Your shop is not connected to this distributor.',
            ], 403);
        }

        if ($shop->status !== Shop::STATUS_APPROVED) {
            return response()->json([
                'ok' => false,
                'message' => 'Your shop account with ' . $distributor->business_name . ' is currently ' . $shop->status . '.',
            ], 403);
        }

        $categories = ProductCategory::where('distributor_id', $distributor->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $brands = Brand::where('distributor_id', $distributor->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Brand $b) => [
                'id' => $b->id,
                'name' => $b->name,
                'logo' => $this->publicUrl($b->logo),
            ]);

        $products = Product::where('distributor_id', $distributor->id)
            ->where('is_active', true)
            ->with(['category', 'brand', 'measurement'])
            ->orderBy('name')
            ->get()
            ->map(function (Product $p): array {
                $images = is_array($p->images)
                    ? array_values(array_filter(array_map(fn ($img) => $this->publicUrl($img), $p->images)))
                    : [];

                $packagingType = $p->selling_packaging_type ?: 'unit';
                $packagingLabel = Bee2BixConstants::PACKAGING_TYPES[$packagingType] ?? ucfirst($packagingType);
                $itemsPerPack = max(1.0, (float) ($p->items_per_pack ?: 1));

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'barcode' => $p->barcode,
                    'product_code' => $p->product_code,
                    'category_id' => $p->product_category_id,
                    'category_name' => $p->category?->name ?? 'General',
                    'brand_id' => $p->brand_id,
                    'brand_name' => $p->brand?->name,
                    'size_with_dimension' => $p->size_with_dimension,
                    'description' => $p->description,
                    'images' => $images,
                    'primary_image' => $images[0] ?? null,
                    'wholesale_price' => (float) $p->wholesale_price,
                    'discount_percentage' => (float) $p->discount_percentage,
                    'net_wholesale_price' => $p->net_wholesale_price,
                    'selling_packaging_type' => $packagingType,
                    'packaging_label' => $packagingLabel,
                    'items_per_pack' => $itemsPerPack,
                    'pack_selling_price' => (float) $p->pack_selling_price,
                    'stock_quantity' => (float) $p->stock_quantity,
                ];
            });

        return response()->json([
            'ok' => true,
            'distributor' => $this->formatDistributorCard($shop),
            'categories' => $categories,
            'brands' => $brands,
            'products' => $products,
        ]);
    }

    public function orders(Request $request): JsonResponse
    {
        $user = $this->ensureShopOwner($request);
        $shopIds = $this->getUserShops($user)->pluck('id')->all();

        $query = Order::query()
            ->with(['distributor', 'salesRep', 'items'])
            ->whereIn('shop_id', $shopIds)
            ->latest();

        if ($request->filled('status') && $request->string('status')->toString() !== 'all') {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('distributor_id')) {
            $query->where('distributor_id', $request->integer('distributor_id'));
        }

        $orders = $query->get()->map(fn (Order $o) => $this->formatOrder($o))->values();

        return response()->json([
            'ok' => true,
            'orders' => $orders,
        ]);
    }

    public function placeOrder(Request $request): JsonResponse
    {
        $user = $this->ensureShopOwner($request);

        $validated = $request->validate([
            'distributor_id' => ['required', 'integer', 'exists:distributors,id'],
            'payment_method' => ['required', Rule::in([Order::PAYMENT_COD, Order::PAYMENT_CREDIT])],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:1'],
        ]);

        $shop = $this->getUserShops($user)->firstWhere('distributor_id', (int) $validated['distributor_id']);

        if (! $shop || $shop->status !== Shop::STATUS_APPROVED) {
            return response()->json([
                'ok' => false,
                'message' => 'Your shop is not approved to place orders with this distributor.',
            ], 403);
        }

        $productIds = collect($validated['items'])->pluck('product_id')->unique()->all();
        $products = Product::where('distributor_id', $shop->distributor_id)
            ->where('is_active', true)
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $linePayloads = [];
        $subtotal = 0.0;
        $discountTotal = 0.0;

        foreach ($validated['items'] as $row) {
            $product = $products->get((int) $row['product_id']);
            if (! $product) {
                return response()->json([
                    'ok' => false,
                    'message' => 'One or more selected products are no longer available.',
                ], 422);
            }

            $qty = round((float) $row['quantity'], 2);
            if ((float) $product->stock_quantity < $qty) {
                return response()->json([
                    'ok' => false,
                    'message' => "Insufficient stock for {$product->name}. Available: "
                        . rtrim(rtrim(number_format((float) $product->stock_quantity, 2, '.', ''), '0'), '.') . '.',
                ], 422);
            }

            $unitPrice = (float) $product->wholesale_price;
            $discPct = (float) $product->discount_percentage;
            $gross = round($unitPrice * $qty, 2);
            $disc = round($gross * ($discPct / 100), 2);
            $lineTotal = round($gross - $disc, 2);

            $subtotal += $gross;
            $discountTotal += $disc;

            $linePayloads[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit_price' => $unitPrice,
                'discount_percentage' => $discPct,
                'quantity' => $qty,
                'line_total' => $lineTotal,
            ];
        }

        $totalAmount = round($subtotal - $discountTotal, 2);

        if ($validated['payment_method'] === Order::PAYMENT_CREDIT) {
            $available = $shop->available_credit;
            if ($totalAmount > $available) {
                return response()->json([
                    'ok' => false,
                    'code' => 'CREDIT_LIMIT_EXCEEDED',
                    'message' => 'Credit limit exceeded! Order total is LKR '
                        . number_format($totalAmount, 2)
                        . ', but your available credit with '
                        . $shop->distributor->business_name
                        . ' is LKR ' . number_format($available, 2) . '.',
                ], 422);
            }
        }

        $order = DB::transaction(function () use ($shop, $validated, $subtotal, $discountTotal, $totalAmount, $linePayloads): Order {
            $order = Order::create([
                'distributor_id' => $shop->distributor_id,
                'shop_id' => $shop->id,
                'payment_method' => $validated['payment_method'],
                'payment_status' => Order::PAYMENT_STATUS_UNPAID,
                'status' => Order::STATUS_PENDING,
                'subtotal' => round($subtotal, 2),
                'discount_total' => round($discountTotal, 2),
                'total_amount' => $totalAmount,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($linePayloads as $line) {
                OrderItem::create([
                    'order_id' => $order->id,
                    ...$line,
                ]);
            }

            return $order->load(['distributor', 'salesRep', 'items']);
        });

        return response()->json([
            'ok' => true,
            'message' => "Order {$order->order_number} submitted successfully!",
            'order' => $this->formatOrder($order),
        ], 201);
    }

    public function confirmReceived(Request $request, Order $order): JsonResponse
    {
        $user = $this->ensureShopOwner($request);
        $shopIds = $this->getUserShops($user)->pluck('id')->all();

        abort_unless(in_array($order->shop_id, $shopIds, true), 403);

        if (! in_array($order->status, [Order::STATUS_OUT_FOR_DELIVERY, Order::STATUS_READY], true)) {
            return response()->json([
                'ok' => false,
                'message' => 'This order is not ready for delivery confirmation yet.',
            ], 422);
        }

        app(InventoryService::class)->confirmDelivery($order);
        $order->refresh()->load(['distributor', 'salesRep', 'items']);

        return response()->json([
            'ok' => true,
            'message' => "Order {$order->order_number} marked as received!",
            'order' => $this->formatOrder($order),
        ]);
    }

    public function invoice(Request $request, Order $order): View
    {
        $user = $this->ensureShopOwner($request);
        $shopIds = $this->getUserShops($user)->pluck('id')->all();

        abort_unless(in_array($order->shop_id, $shopIds, true), 403);

        $order->load(['shop', 'salesRep', 'items.product.measurement', 'distributor']);

        return view('distributor.invoice', [
            'order' => $order,
            'distributor' => $order->distributor,
        ]);
    }

    public function payments(Request $request): JsonResponse
    {
        $user = $this->ensureShopOwner($request);
        $shops = $this->getUserShops($user);
        $shopIds = $shops->pluck('id')->all();

        $payments = ShopPayment::query()
            ->with(['distributor', 'order'])
            ->whereIn('shop_id', $shopIds)
            ->latest()
            ->get()
            ->map(fn (ShopPayment $p) => [
                'id' => $p->id,
                'payment_reference' => $p->payment_reference,
                'distributor_id' => $p->distributor_id,
                'distributor_name' => $p->distributor?->business_name ?? 'Distributor',
                'order_number' => $p->order?->order_number,
                'amount' => (float) $p->amount,
                'payment_method' => $p->payment_method,
                'bank_slip_url' => $this->publicUrl($p->bank_slip),
                'payment_date' => $p->payment_date?->format('M d, Y'),
                'status' => $p->status,
                'notes' => $p->notes,
            ])
            ->values();

        return response()->json([
            'ok' => true,
            'distributors' => $shops->map(fn (Shop $s) => $this->formatDistributorCard($s))->values()->all(),
            'payments' => $payments,
        ]);
    }

    public function submitPayment(Request $request): JsonResponse
    {
        $user = $this->ensureShopOwner($request);

        $validated = $request->validate([
            'distributor_id' => ['required', 'integer', 'exists:distributors,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', Rule::in(['bank_transfer', 'cash', 'cheque'])],
            'payment_date' => ['required', 'date'],
            'payment_reference' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:500'],
            'bank_slip' => ['nullable', 'file', 'max:2048', 'mimetypes:image/png,image/jpeg,image/webp'],
        ]);

        $shop = $this->getUserShops($user)->firstWhere('distributor_id', (int) $validated['distributor_id']);
        if (! $shop) {
            return response()->json([
                'ok' => false,
                'message' => 'You are not connected to this distributor.',
            ], 403);
        }

        $orderId = null;
        if (filled($validated['order_id'] ?? null)) {
            $order = Order::where('id', (int) $validated['order_id'])
                ->where('shop_id', $shop->id)
                ->first();
            $orderId = $order?->id;
        }

        $slipPath = null;
        if ($request->hasFile('bank_slip') && $request->file('bank_slip')->isValid()) {
            $slipPath = $request->file('bank_slip')->store('bank-slips', 'public');
        }

        $payment = ShopPayment::create([
            'distributor_id' => $shop->distributor_id,
            'shop_id' => $shop->id,
            'order_id' => $orderId,
            'payment_reference' => filled($validated['payment_reference'] ?? null)
                ? trim((string) $validated['payment_reference'])
                : null,
            'amount' => round((float) $validated['amount'], 2),
            'payment_method' => $validated['payment_method'],
            'bank_slip' => $slipPath,
            'payment_date' => $validated['payment_date'],
            'status' => ShopPayment::STATUS_PENDING,
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Payment {$payment->payment_reference} submitted! Your credit balance will update once the distributor approves it.",
        ], 201);
    }

    public function returns(Request $request): JsonResponse
    {
        $user = $this->ensureShopOwner($request);
        $shops = $this->getUserShops($user);
        $shopIds = $shops->pluck('id')->all();

        $returns = ShopReturn::query()
            ->with(['distributor', 'product', 'order'])
            ->whereIn('shop_id', $shopIds)
            ->latest()
            ->get()
            ->map(fn (ShopReturn $r) => [
                'id' => $r->id,
                'return_no' => $r->return_no,
                'distributor_name' => $r->distributor?->business_name ?? 'Distributor',
                'order_number' => $r->order?->order_number,
                'product_name' => $r->product?->name ?? 'Product',
                'quantity' => (float) $r->quantity,
                'unit_price' => (float) $r->unit_price,
                'total_amount' => (float) $r->total_amount,
                'condition' => $r->condition,
                'reason' => $r->reason,
                'return_date' => $r->return_date?->format('M d, Y'),
                'status' => $r->status,
            ])
            ->values();

        return response()->json([
            'ok' => true,
            'returns' => $returns,
        ]);
    }

    public function submitReturn(Request $request): JsonResponse
    {
        $user = $this->ensureShopOwner($request);

        $validated = $request->validate([
            'distributor_id' => ['required', 'integer', 'exists:distributors,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'numeric', 'min:1'],
            'condition' => ['required', Rule::in([
                ShopReturn::CONDITION_RESELLABLE,
                ShopReturn::CONDITION_DAMAGED,
                ShopReturn::CONDITION_EXPIRED,
            ])],
            'reason' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $shop = $this->getUserShops($user)->firstWhere('distributor_id', (int) $validated['distributor_id']);
        if (! $shop) {
            return response()->json([
                'ok' => false,
                'message' => 'You are not connected to this distributor.',
            ], 403);
        }

        $product = Product::where('distributor_id', $shop->distributor_id)
            ->find($validated['product_id']);

        if (! $product) {
            return response()->json([
                'ok' => false,
                'message' => 'Selected product does not belong to this distributor.',
            ], 422);
        }

        $orderId = null;
        if (filled($validated['order_id'] ?? null)) {
            $order = Order::where('id', (int) $validated['order_id'])
                ->where('shop_id', $shop->id)
                ->first();
            $orderId = $order?->id;
        }

        $return = ShopReturn::create([
            'distributor_id' => $shop->distributor_id,
            'shop_id' => $shop->id,
            'order_id' => $orderId,
            'product_id' => $product->id,
            'quantity' => round((float) $validated['quantity'], 2),
            'unit_price' => $product->net_wholesale_price,
            'condition' => $validated['condition'],
            'reason' => trim($validated['reason']),
            'return_date' => now()->toDateString(),
            'status' => ShopReturn::STATUS_PENDING,
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Return request {$return->return_no} submitted for distributor review.",
        ], 201);
    }
}
