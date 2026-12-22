<?php

namespace Tests\Feature;

use App\Models\Distributor;
use App\Models\Grn;
use App\Models\GrnItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopPayment;
use App\Models\ShopReturn;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShopOwnerPortalTest extends TestCase
{
    use RefreshDatabase;

    private function createDistributor(string $email, string $name): array
    {
        $user = User::create([
            'name' => "{$name} Owner",
            'email' => $email,
            'password' => Hash::make('Dist@#2027'),
            'role' => User::ROLE_DISTRIBUTOR,
            'is_active' => true,
        ]);

        $distributor = Distributor::create([
            'user_id' => $user->id,
            'business_name' => $name,
            'owner_name' => "{$name} Owner",
            'personal_contact' => '+94 77 100 0000',
            'personal_email' => $email,
            'industry_type' => 'FMCG & Grocery Wholesale',
            'location_address' => 'Colombo 11',
            'business_contact' => '+94 11 200 0000',
            'business_email' => $email,
            'subscription_plan' => 'Growth',
            'subscription_status' => Distributor::SUBSCRIPTION_ACTIVE,
            'status' => Distributor::STATUS_ACTIVE,
        ]);

        return [$user, $distributor];
    }

    public function test_shop_owner_sees_all_connected_distributors_and_completes_full_order_payment_return_flow(): void
    {
        Storage::fake('public');

        [$distUser1, $dist1] = $this->createDistributor('gocart@dist.lk', 'Go Cart');
        [, $dist2] = $this->createDistributor('medway@dist.lk', 'Med Way');
        [, $unlinkedDist] = $this->createDistributor('other@dist.lk', 'Unlinked Wholesale');

        // Shop Owner user linked to BOTH Go Cart and Med Way
        $shopUser = User::create([
            'name' => 'Saman Perera',
            'email' => 'pereramart@gmail.com',
            'password' => Hash::make('Shop@#2027'),
            'role' => User::ROLE_SHOP_OWNER,
            'phone' => '+94 77 555 8899',
            'is_active' => true,
        ]);

        $shop1 = Shop::create([
            'distributor_id' => $dist1->id,
            'user_id' => $shopUser->id,
            'shop_name' => 'Perera Super Mart',
            'owner_name' => 'Saman Perera',
            'contact_no' => '+94 77 555 8899',
            'location' => 'Nugegoda',
            'email' => 'pereramart@gmail.com',
            'credit_limit' => 50000,
            'credit_balance' => 0,
            'status' => Shop::STATUS_APPROVED,
        ]);

        Shop::create([
            'distributor_id' => $dist2->id,
            'user_id' => $shopUser->id,
            'shop_name' => 'Perera Super Mart',
            'owner_name' => 'Saman Perera',
            'contact_no' => '+94 77 555 8899',
            'location' => 'Nugegoda',
            'email' => 'pereramart@gmail.com',
            'credit_limit' => 75000,
            'credit_balance' => 10000,
            'status' => Shop::STATUS_APPROVED,
        ]);

        // Seed stocked product under Go Cart
        $supplier = Supplier::create([
            'distributor_id' => $dist1->id,
            'name' => 'Beverage Supply',
            'phone' => '+94 11 333 4444',
        ]);

        $product = Product::create([
            'distributor_id' => $dist1->id,
            'product_code' => 'EGB-500',
            'name' => 'Elephant House EGB 500ml',
            'wholesale_price' => 200,
            'selling_packaging_type' => 'case',
            'items_per_pack' => 12,
            'pack_selling_price' => 2400,
            'discount_percentage' => 0,
            'is_active' => true,
        ]);

        $grn = Grn::create([
            'distributor_id' => $dist1->id,
            'supplier_id' => $supplier->id,
            'grn_invoice_no' => 'GRN-SHOP-01',
            'type' => Grn::TYPE_DIRECT,
            'received_date' => now()->toDateString(),
        ]);

        GrnItem::create([
            'grn_id' => $grn->id,
            'product_id' => $product->id,
            'product_code' => 'EGB-500',
            'product_name' => $product->name,
            'packaging_type' => 'case',
            'pack_quantity' => 50,
            'items_per_pack' => 12,
            'pack_price' => 1800,
            'unit_price' => 150,
            'quantity' => 600,
            'total_price' => 90000,
            'selling_pack_price' => 2400,
            'selling_unit_price' => 200,
        ]);

        $inventory = app(InventoryService::class);
        $inventory->finalizeGrn($grn);

        // 1. Login at / identifies shop_owner role and redirects to /shop
        $this->postJson('/login', [
            'email' => 'pereramart@gmail.com',
            'password' => 'Shop@#2027',
        ])->assertOk()->assertJsonPath('redirect_to', '/shop');

        $this->get('/shop')->assertOk();

        // 2. Overview lists BOTH connected distributors (Go Cart & Med Way), NOT Unlinked Wholesale
        $overview = $this->getJson('/shop/api/overview')->assertOk();
        $overview->assertJsonPath('summary.connected_distributors', 2)
            ->assertJsonPath('summary.total_credit_limit', 125000);

        $distNames = collect($overview->json('distributors'))->pluck('business_name')->all();
        $this->assertContains('Go Cart', $distNames);
        $this->assertContains('Med Way', $distNames);
        $this->assertNotContains('Unlinked Wholesale', $distNames);

        // 3. Catalog works for Go Cart and blocks unlinked distributor
        $this->getJson("/shop/api/distributors/{$dist1->id}/catalog")
            ->assertOk()
            ->assertJsonPath('products.0.name', 'Elephant House EGB 500ml');

        $this->getJson("/shop/api/distributors/{$unlinkedDist->id}/catalog")
            ->assertForbidden();

        // 4. Credit Limit Guard blocks order exceeding LKR 50,000 available credit (300 x 200 = 60,000)
        $this->postJson('/shop/api/orders', [
            'distributor_id' => $dist1->id,
            'payment_method' => 'credit',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 300],
            ],
        ])->assertStatus(422)->assertJsonPath('code', 'CREDIT_LIMIT_EXCEEDED');

        // 5. Valid Credit Order (100 x 200 = LKR 20,000) succeeds
        $orderRes = $this->postJson('/shop/api/orders', [
            'distributor_id' => $dist1->id,
            'payment_method' => 'credit',
            'notes' => 'Deliver before 2pm',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 100],
            ],
        ])->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('order.total_amount', 20000);

        $order = Order::findOrFail($orderRes->json('order.id'));

        // Distributor accepts (deducts stock & adds credit), marks Ready (invoice), and dispatches (OTP)
        $inventory->acceptOrder($order);
        $inventory->markReadyForDelivery($order->fresh());
        $inventory->dispatchOrder($order->fresh());

        $this->assertEquals(500.0, (float) $product->fresh()->stock_quantity);
        $this->assertEquals(20000.0, (float) $shop1->fresh()->credit_balance);

        // Shop Owner views printable invoice and marks order as Received
        $this->get(route('shop.orders.invoice', ['order' => $order->id]))
            ->assertOk()
            ->assertSee($order->fresh()->invoice_number);

        $this->postJson("/shop/api/orders/{$order->id}/confirm-received")
            ->assertOk()
            ->assertJsonPath('order.status', Order::STATUS_DELIVERED);

        // 6. Shop Owner uploads Bank Slip payment -> Distributor approves -> Credit drops
        $tinyPng = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );
        $slip = UploadedFile::fake()->createWithContent('bank-slip.png', $tinyPng);

        $this->post('/shop/api/payments', [
            'distributor_id' => $dist1->id,
            'order_id' => $order->id,
            'amount' => 12000,
            'payment_method' => 'bank_transfer',
            'payment_date' => now()->toDateString(),
            'payment_reference' => 'BOC-88219',
            'bank_slip' => $slip,
        ], ['Accept' => 'application/json'])->assertCreated();

        $payment = ShopPayment::firstOrFail();
        $this->assertNotNull($payment->bank_slip);
        Storage::disk('public')->assertExists($payment->bank_slip);

        $inventory->approveShopPayment($payment, $distUser1);
        $this->assertEquals(8000.0, (float) $shop1->fresh()->credit_balance);

        // 7. Shop Owner submits a Return Request
        $this->postJson('/shop/api/returns', [
            'distributor_id' => $dist1->id,
            'product_id' => $product->id,
            'quantity' => 5,
            'condition' => ShopReturn::CONDITION_DAMAGED,
            'reason' => 'Broken bottle caps',
        ])->assertCreated()->assertJsonPath('ok', true);

        $this->assertDatabaseHas('shop_returns', [
            'shop_id' => $shop1->id,
            'product_id' => $product->id,
            'status' => ShopReturn::STATUS_PENDING,
        ]);
    }
}
