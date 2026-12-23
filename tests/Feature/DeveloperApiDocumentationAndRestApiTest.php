<?php

namespace Tests\Feature;

use App\Models\Distributor;
use App\Models\Order;
use App\Models\SalesRep;
use App\Models\Shop;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DeveloperApiDocumentationAndRestApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_developer_api_documentation_is_super_admin_only_and_renders_postman_reference(): void
    {
        $this->seed(UserSeeder::class);
        $admin = User::where('email', 'bee2bix2027@gmail.com')->firstOrFail();

        $shopUser = User::create([
            'name' => 'Shop Tester',
            'email' => 'shop-docs@bee2bix.lk',
            'password' => Hash::make('Shop@#2027'),
            'role' => User::ROLE_SHOP_OWNER,
            'is_active' => true,
        ]);

        // Guests redirect to login; non-super-admins get 403
        $this->get('/admin/developer/api-documentation')->assertRedirect('/');
        $this->actingAs($shopUser)->get('/admin/developer/api-documentation')->assertForbidden();

        // Admin sidebar contains Developer -> API Documentation
        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Developer')
            ->assertSee('API Documentation');

        // Super Admin loads full Postman-ready API Reference
        $this->actingAs($admin)
            ->get('/admin/developer/api-documentation')
            ->assertOk()
            ->assertSee('API Reference')
            ->assertSee('REST API v1.0')
            ->assertSee('Super Admin Only')
            ->assertSee('POSTMAN REQUEST CONFIGURATION')
            ->assertSee('Health &amp; Public Onboarding', false)
            ->assertSee('Authentication (Sanctum)')
            ->assertSee('SHOP OWNER MOBILE API')
            ->assertSee('DISTRIBUTOR &amp; SALES REP API', false)
            ->assertSee('SUPER ADMIN API')
            ->assertSee('/api/v1/auth/login')
            ->assertSee('/api/v1/shop/pos/sales');
    }

    public function test_rest_api_v1_health_auth_and_role_endpoints_work_with_sanctum(): void
    {
        $this->seed(UserSeeder::class);
        $admin = User::where('email', 'bee2bix2027@gmail.com')->firstOrFail();

        // 1. Public Health Check
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('service', 'Bee2Bix Core REST API');

        // Set up Distributor, Sales Rep, Shop Owner, and Order
        $distUser = User::create([
            'name' => 'Go Cart Owner',
            'email' => 'gocart-api@bee2bix.lk',
            'password' => Hash::make('Dist@#2027'),
            'role' => User::ROLE_DISTRIBUTOR,
            'is_active' => true,
        ]);

        $distributor = Distributor::create([
            'user_id' => $distUser->id,
            'business_name' => 'Go Cart API',
            'owner_name' => 'Go Cart Owner',
            'personal_contact' => '+94 77 111 1111',
            'personal_email' => 'gocart-api@bee2bix.lk',
            'industry_type' => 'FMCG & Grocery Wholesale',
            'location_address' => 'Colombo 11',
            'business_contact' => '+94 11 222 2222',
            'business_email' => 'gocart-api@bee2bix.lk',
            'subscription_plan' => 'Growth',
            'subscription_status' => Distributor::SUBSCRIPTION_ACTIVE,
            'status' => Distributor::STATUS_ACTIVE,
        ]);

        $repUser = User::create([
            'name' => 'Nuwan Rep',
            'email' => 'rep-api@bee2bix.lk',
            'password' => Hash::make('Rep@#2027'),
            'role' => User::ROLE_SALES_REP,
            'is_active' => true,
        ]);

        $rep = SalesRep::create([
            'distributor_id' => $distributor->id,
            'user_id' => $repUser->id,
            'name' => 'Nuwan Rep',
            'id_no' => '950011223V',
            'email' => 'rep-api@bee2bix.lk',
            'phone' => '+94 77 333 3333',
            'is_active' => true,
        ]);

        $shopUser = User::create([
            'name' => 'Jude Perera',
            'email' => 'jude-api@bee2bix.lk',
            'password' => Hash::make('Shop@#2027'),
            'role' => User::ROLE_SHOP_OWNER,
            'is_active' => true,
        ]);

        $shop = Shop::create([
            'distributor_id' => $distributor->id,
            'user_id' => $shopUser->id,
            'shop_name' => 'Jude Grocery API',
            'owner_name' => 'Jude Perera',
            'contact_no' => '+94 77 444 4444',
            'location' => 'Maharagama',
            'email' => 'jude-api@bee2bix.lk',
            'credit_limit' => 250000,
            'credit_balance' => 0,
            'status' => Shop::STATUS_APPROVED,
        ]);

        $order = Order::create([
            'distributor_id' => $distributor->id,
            'shop_id' => $shop->id,
            'sales_rep_id' => $rep->id,
            'payment_method' => Order::PAYMENT_COD,
            'subtotal' => 5000,
            'discount_total' => 0,
            'total_amount' => 5000,
            'status' => Order::STATUS_OUT_FOR_DELIVERY,
            'delivery_otp' => '654321',
        ]);

        // 2. Shop Owner Sanctum login + Mobile endpoints + RBAC isolation
        $shopToken = $this->postJson('/api/v1/auth/login', [
            'email' => 'jude-api@bee2bix.lk',
            'password' => 'Shop@#2027',
            'device_name' => 'flutter-test',
        ])->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.role', User::ROLE_SHOP_OWNER)
            ->json('token');

        $this->withToken($shopToken)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('user.email', 'jude-api@bee2bix.lk');
        $this->withToken($shopToken)->getJson('/api/v1/shop/overview')->assertOk()->assertJsonPath('ok', true);
        $this->withToken($shopToken)->getJson('/api/v1/shop/stock')->assertOk()->assertJsonPath('ok', true);
        $this->withToken($shopToken)->getJson('/api/v1/shop/pos/products')->assertOk()->assertJsonPath('ok', true);
        $this->withToken($shopToken)->getJson('/api/v1/shop/accounts')->assertOk()->assertJsonPath('ok', true);
        $this->withToken($shopToken)->getJson('/api/v1/shop/profile')->assertOk()->assertJsonPath('ok', true);
        $this->withToken($shopToken)->getJson('/api/v1/admin/overview')->assertForbidden();
        $this->withToken($shopToken)->getJson('/api/v1/distributor/dashboard')->assertForbidden();

        // 3. Distributor Owner & Sales Rep Sanctum endpoints + OTP secrecy
        $this->app['auth']->forgetGuards();
        $distToken = $distUser->createToken('dist-mobile')->plainTextToken;
        $this->withToken($distToken)->getJson('/api/v1/distributor/dashboard')->assertOk()->assertJsonPath('role', User::ROLE_DISTRIBUTOR);
        $this->withToken($distToken)->getJson('/api/v1/distributor/stock')->assertOk();
        $this->withToken($distToken)->getJson('/api/v1/distributor/shops')->assertOk();
        $this->withToken($distToken)->getJson('/api/v1/distributor/sales-reps')->assertOk();
        $this->withToken($distToken)->getJson("/api/v1/distributor/orders/{$order->id}")->assertOk()->assertJsonPath('order.delivery_otp', '654321');

        $this->app['auth']->forgetGuards();
        $repToken = $repUser->createToken('rep-mobile')->plainTextToken;
        $this->withToken($repToken)->getJson('/api/v1/distributor/dashboard')->assertOk()->assertJsonPath('role', User::ROLE_SALES_REP);
        $this->withToken($repToken)->getJson("/api/v1/distributor/orders/{$order->id}")->assertOk()->assertJsonPath('order.delivery_otp', null);
        $this->withToken($repToken)->getJson('/api/v1/distributor/shops')->assertForbidden();
        $this->withToken($repToken)->getJson('/api/v1/distributor/sales-reps')->assertForbidden();

        // 4. Super Admin Sanctum endpoints + P&L API
        $this->app['auth']->forgetGuards();
        $adminToken = $admin->createToken('admin-api')->plainTextToken;
        $this->withToken($adminToken)->getJson('/api/v1/admin/overview')->assertOk()->assertJsonPath('ok', true);
        $this->withToken($adminToken)->getJson('/api/v1/admin/distributors')->assertOk()->assertJsonPath('ok', true);
        $this->withToken($adminToken)->getJson('/api/v1/admin/shops')->assertOk()->assertJsonPath('ok', true);
        $this->withToken($adminToken)->getJson('/api/v1/admin/orders')->assertOk()->assertJsonPath('ok', true);
        $this->withToken($adminToken)->getJson("/api/v1/admin/analytics/distributor/{$distributor->id}")->assertOk()->assertJsonPath('ok', true);
        $this->withToken($adminToken)->getJson("/api/v1/admin/analytics/shop/{$shopUser->id}")->assertOk()->assertJsonPath('ok', true);

        // 5. Logout-all revokes tokens cleanly
        $this->withToken($adminToken)->postJson('/api/v1/auth/logout-all')->assertOk()->assertJsonPath('revoked_tokens', 1);
    }
}
