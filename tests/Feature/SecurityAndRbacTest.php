<?php

namespace Tests\Feature;

use App\Events\OrderPlaced;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class SecurityAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_on_html_and_gets_401_on_json(): void
    {
        $this->get(route('kitchen.index'))->assertRedirect(route('login'));
        $this->get(route('cashier.index'))->assertRedirect(route('login'));
        $this->get(route('products.index'))->assertRedirect(route('login'));

        $this->getJson(route('kitchen.index'))->assertStatus(401);
        $this->getJson(route('cashier.index'))->assertStatus(401);
    }

    public function test_role_middleware_enforces_redirects_and_json_403(): void
    {
        $cashier = User::factory()->withRole('cashier')->create();
        $kitchen = User::factory()->withRole('kitchen')->create();
        $customer = User::factory()->withRole('customer')->create();
        $admin = User::factory()->withRole('admin')->create();

        $table = Table::create(['name' => 'Bàn RBAC', 'status' => 'empty', 'qr_token' => 'rbac_tok_123']);
        $order = Order::create(['table_id' => $table->id, 'status' => 'active', 'total_amount' => 0]);

        // Cashier cannot access Kitchen or Admin-only endpoints
        $this->actingAs($cashier)
            ->get(route('kitchen.index'))
            ->assertRedirect(route('cashier.index'));
        $this->actingAs($cashier)
            ->postJson(route('kitchen.update-status', $order), ['status' => 'cooking'])
            ->assertStatus(403);
        $this->actingAs($cashier)
            ->getJson(route('products.index'))
            ->assertStatus(403);
        $this->actingAs($cashier)
            ->getJson(route('options.index'))
            ->assertStatus(403);
        $this->actingAs($cashier)
            ->getJson(route('inventory.index'))
            ->assertStatus(403);
        $this->actingAs($cashier)
            ->getJson(route('reports.index'))
            ->assertStatus(403);

        // Kitchen cannot access Cashier, Shifts, or Admin-only endpoints
        $this->actingAs($kitchen)
            ->get(route('cashier.index'))
            ->assertRedirect(route('kitchen.index'));
        $this->actingAs($kitchen)
            ->postJson(route('cashier.checkout', $table), ['payment_method' => 'cash'])
            ->assertStatus(403);
        $this->actingAs($kitchen)
            ->getJson(route('shifts.index'))
            ->assertStatus(403);
        $this->actingAs($kitchen)
            ->getJson(route('tables.index'))
            ->assertStatus(403);

        // Customer cannot access staff routes
        $this->actingAs($customer)
            ->get(route('kitchen.index'))
            ->assertRedirect('/');
        $this->actingAs($customer)
            ->getJson(route('cashier.index'))
            ->assertStatus(403);

        // Admin can access all areas
        $this->actingAs($admin)->get(route('kitchen.index'))->assertOk();
        $this->actingAs($admin)->get(route('cashier.index'))->assertOk();
        $this->actingAs($admin)->get(route('shifts.index'))->assertOk();
        $this->actingAs($admin)->get(route('products.index'))->assertOk();
        $this->actingAs($admin)->get(route('options.index'))->assertOk();
        $this->actingAs($admin)->get(route('inventory.index'))->assertOk();
        $this->actingAs($admin)->get(route('reports.index'))->assertOk();
    }

    public function test_table_hides_qr_token_in_serialization_and_cashier_view(): void
    {
        $cashier = User::factory()->withRole('cashier')->create();
        $secretToken = 'super_secret_qr_token_xyz_999';
        $table = Table::create([
            'name' => 'Bàn Ẩn Token',
            'status' => 'empty',
            'qr_token' => $secretToken,
        ]);

        $serialized = $table->toArray();
        $this->assertArrayNotHasKey('qr_token', $serialized);
        $this->assertStringNotContainsString($secretToken, $table->toJson());

        $response = $this->actingAs($cashier)->get(route('cashier.index'));
        $response->assertOk();
        $response->assertDontSee($secretToken);
    }

    public function test_menu_checkout_ignores_client_price_and_rejects_invalid_payloads(): void
    {
        Event::fake([OrderPlaced::class]);

        $table = Table::create(['name' => 'Bàn Price', 'status' => 'empty', 'qr_token' => 'price_tok_1']);
        $category = Category::create(['name' => 'Cà phê', 'sort_order' => 1]);

        $availableProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Latte',
            'price' => 45000,
            'is_available' => true,
        ]);

        $unavailableProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Món Ngừng Bán',
            'price' => 50000,
            'is_available' => false,
        ]);

        $validSize = ProductOption::create([
            'name' => 'Size L',
            'type' => 'size',
            'price_adjustment' => 10000,
            'is_available' => true,
        ]);
        $secondSize = ProductOption::create([
            'name' => 'Size M',
            'type' => 'size',
            'price_adjustment' => 0,
            'is_available' => true,
        ]);
        $unavailableOption = ProductOption::create([
            'name' => 'Topping Hết',
            'type' => 'topping',
            'price_adjustment' => 5000,
            'is_available' => false,
        ]);
        $unattachedOption = ProductOption::create([
            'name' => 'Option Khác',
            'type' => 'topping',
            'price_adjustment' => 7000,
            'is_available' => true,
        ]);

        $availableProduct->options()->attach([$validSize->id, $secondSize->id, $unavailableOption->id]);

        // Multiple size options for one cart item rejected with 422
        $this->postJson(route('menu.checkout', 'price_tok_1'), [
            'cart' => [[
                'id' => $availableProduct->id,
                'quantity' => 1,
                'option_ids' => [$validSize->id, $secondSize->id],
            ]],
        ])->assertStatus(422)->assertJson(['success' => false]);

        // Empty cart rejected
        $this->postJson(route('menu.checkout', 'price_tok_1'), ['cart' => []])
            ->assertStatus(422);

        // Bad quantity rejected
        $this->postJson(route('menu.checkout', 'price_tok_1'), [
            'cart' => [['id' => $availableProduct->id, 'quantity' => 0]],
        ])->assertStatus(422);

        // Non-existent option_id rejected
        $this->postJson(route('menu.checkout', 'price_tok_1'), [
            'cart' => [['id' => $availableProduct->id, 'quantity' => 1, 'option_ids' => [999999]]],
        ])->assertStatus(422);

        // Unavailable product rejected
        $this->postJson(route('menu.checkout', 'price_tok_1'), [
            'cart' => [['id' => $unavailableProduct->id, 'quantity' => 1]],
        ])->assertStatus(422);

        // Client attempts to tamper price to 1đ and attach unavailable/unattached options
        $response = $this->postJson(route('menu.checkout', 'price_tok_1'), [
            'cart' => [[
                'id' => $availableProduct->id,
                'quantity' => 2,
                'price' => 1,
                'option_ids' => [$validSize->id, $unavailableOption->id, $unattachedOption->id],
                'note' => 'Ít đường',
            ]],
        ]);

        $response->assertOk()->assertJson([
            'success' => true,
            'total_amount' => 110000.0,
        ]);

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertEquals(110000.0, (float) $order->total_amount);

        $item = $order->orderItems()->first();
        $this->assertEquals(55000.0, (float) $item->price);
        $this->assertCount(1, $item->options_json);
        $this->assertSame('Size L', $item->options_json[0]['name']);
    }

    public function test_broadcasting_auth_authorizes_staff_and_blocks_customer_or_guest(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-reverb-key',
            'broadcasting.connections.reverb.secret' => 'test-reverb-secret',
            'broadcasting.connections.reverb.app_id' => '123456',
        ]);
        Broadcast::forgetDrivers();
        require base_path('routes/channels.php');

        $payload = [
            'channel_name' => 'private-kitchen',
            'socket_id' => '1234.5678',
        ];

        // Guest denied
        $this->postJson('/broadcasting/auth', $payload)->assertStatus(403);

        // Customer denied
        $customer = User::factory()->withRole('customer')->create();
        $this->actingAs($customer)->postJson('/broadcasting/auth', $payload)->assertStatus(403);

        // Admin, Kitchen, Cashier authorized
        foreach (['admin', 'kitchen', 'cashier'] as $role) {
            $user = User::factory()->withRole($role)->create();
            $this->actingAs($user)
                ->postJson('/broadcasting/auth', $payload)
                ->assertOk()
                ->assertJsonStructure(['auth']);
        }
    }
}
