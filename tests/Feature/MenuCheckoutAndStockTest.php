<?php

namespace Tests\Feature;

use App\Events\OrderPlaced;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\StockTransaction;
use App\Models\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class MenuCheckoutAndStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_index_resolves_valid_qr_and_returns_404_for_invalid_qr(): void
    {
        $table = Table::create(['name' => 'Bàn 01', 'status' => 'empty', 'qr_token' => 'valid_qr_01']);
        $category = Category::create(['name' => 'Trà sữa', 'sort_order' => 1]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Trà Sữa Trân Châu',
            'price' => 35000,
            'is_available' => true,
        ]);
        $hiddenProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Món Đã Ẩn',
            'price' => 99000,
            'is_available' => false,
        ]);

        $sizeL = ProductOption::create(['name' => 'Size L', 'type' => 'size', 'price_adjustment' => 8000, 'is_available' => true]);
        $product->options()->attach($sizeL->id);

        $response = $this->get(route('menu.index', 'valid_qr_01'));
        $response->assertOk();
        $response->assertSee($table->name);
        $response->assertSee($product->name);
        $response->assertSee('Size L');
        $response->assertDontSee($hiddenProduct->name);

        $this->get(route('menu.index', 'nonexistent_qr'))->assertNotFound();
    }

    public function test_checkout_computes_server_options_merges_addons_and_resets_ready_to_active(): void
    {
        Event::fake([OrderPlaced::class]);

        $table = Table::create(['name' => 'Bàn 02', 'status' => 'empty', 'qr_token' => 'qr_02']);
        $category = Category::create(['name' => 'Cà phê', 'sort_order' => 1]);
        $coffee = Product::create([
            'category_id' => $category->id,
            'name' => 'Bạc Xỉu',
            'price' => 30000,
            'is_available' => true,
        ]);
        $cake = Product::create([
            'category_id' => $category->id,
            'name' => 'Croissant',
            'price' => 25000,
            'is_available' => true,
        ]);

        $sizeL = ProductOption::create(['name' => 'Size L', 'type' => 'size', 'price_adjustment' => 8000, 'is_available' => true]);
        $pearl = ProductOption::create(['name' => 'Trân châu trắng', 'type' => 'topping', 'price_adjustment' => 5000, 'is_available' => true]);
        $coffee->options()->attach([$sizeL->id, $pearl->id]);

        // Initial order
        $firstRes = $this->postJson(route('menu.checkout', 'qr_02'), [
            'cart' => [[
                'id' => $coffee->id,
                'quantity' => 2,
                'option_ids' => [$sizeL->id, $pearl->id],
                'note' => 'Ít đá',
            ]],
        ]);

        $firstRes->assertOk()->assertJson([
            'success' => true,
            'total_amount' => 86000.0, // (30000 + 8000 + 5000) * 2
        ]);

        $table->refresh();
        $this->assertSame('occupied', $table->status);

        $order = Order::first();
        $this->assertSame('active', $order->status);
        $item = $order->orderItems()->first();
        $this->assertEquals(43000.0, (float) $item->price);
        $this->assertCount(2, $item->options_json);
        $this->assertStringContainsString('Size L', $item->note);
        $this->assertStringContainsString('Ít đá', $item->note);

        // Simulate Kitchen marking order 'ready'
        $order->update(['status' => 'ready']);

        // Customer places an add-on order in the same session
        $secondRes = $this->postJson(route('menu.checkout', 'qr_02'), [
            'cart' => [[
                'id' => $cake->id,
                'quantity' => 1,
            ]],
        ]);

        $secondRes->assertOk()->assertJson([
            'success' => true,
            'order_id' => $order->id,
            'total_amount' => 111000.0, // 86000 + 25000
        ]);

        $order->refresh();
        $this->assertSame('active', $order->status);
        $this->assertSame(1, Order::count());
        $this->assertSame(2, $order->orderItems()->count());

        Event::assertDispatchedTimes(OrderPlaced::class, 2);
    }

    public function test_checkout_deducts_stock_atomically_and_rolls_back_on_insufficient_stock(): void
    {
        Event::fake([OrderPlaced::class]);

        $table = Table::create(['name' => 'Bàn Kho', 'status' => 'empty', 'qr_token' => 'qr_stock']);
        $category = Category::create(['name' => 'Đồ uống', 'sort_order' => 1]);

        $espresso = Product::create([
            'category_id' => $category->id,
            'name' => 'Espresso',
            'price' => 35000,
            'is_available' => true,
        ]);
        $bottledWater = Product::create([
            'category_id' => $category->id,
            'name' => 'Nước suối',
            'price' => 15000,
            'is_available' => true,
        ]);

        $beans = Ingredient::create([
            'name' => 'Hạt cà phê',
            'unit' => 'g',
            'current_stock' => 50,
            'min_stock_alert' => 20,
        ]);
        $milk = Ingredient::create([
            'name' => 'Sữa tươi',
            'unit' => 'ml',
            'current_stock' => 300,
            'min_stock_alert' => 100,
        ]);

        // Each Espresso uses 20g beans and 100ml milk
        $espresso->ingredients()->attach([
            $beans->id => ['quantity_required' => 20],
            $milk->id => ['quantity_required' => 100],
        ]);

        // Ordering 3 Espressos requires 60g beans (> 50g) -> 422 & full rollback
        $failRes = $this->postJson(route('menu.checkout', 'qr_stock'), [
            'cart' => [
                ['id' => $espresso->id, 'quantity' => 3],
                ['id' => $bottledWater->id, 'quantity' => 1],
            ],
        ]);

        $failRes->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertEquals(50.0, (float) $beans->fresh()->current_stock);
        $this->assertEquals(300.0, (float) $milk->fresh()->current_stock);
        $this->assertSame(0, Order::count());
        $this->assertSame(0, StockTransaction::count());
        $this->assertSame('empty', $table->fresh()->status);

        // Ordering 2 Espressos (40g beans, 200ml milk) + 1 unlinked Bottled Water succeeds
        $okRes = $this->postJson(route('menu.checkout', 'qr_stock'), [
            'cart' => [
                ['id' => $espresso->id, 'quantity' => 2],
                ['id' => $bottledWater->id, 'quantity' => 1],
            ],
        ]);

        $okRes->assertOk()->assertJson([
            'success' => true,
            'total_amount' => 85000.0,
        ]);

        $this->assertEquals(10.0, (float) $beans->fresh()->current_stock);
        $this->assertEquals(100.0, (float) $milk->fresh()->current_stock);

        $order = Order::first();
        $this->assertSame(2, StockTransaction::where('reference_order_id', $order->id)->where('type', 'deduct')->count());
        $this->assertEquals(-40.0, (float) StockTransaction::where('ingredient_id', $beans->id)->value('change_amount'));
        $this->assertEquals(-200.0, (float) StockTransaction::where('ingredient_id', $milk->id)->value('change_amount'));
        Event::assertDispatched(OrderPlaced::class);
    }
}
