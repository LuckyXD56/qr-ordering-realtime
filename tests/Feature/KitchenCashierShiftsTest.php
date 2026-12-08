<?php

namespace Tests\Feature;

use App\Events\OrderStatusUpdated;
use App\Models\Category;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class KitchenCashierShiftsTest extends TestCase
{
    use RefreshDatabase;

    public function test_kitchen_status_transitions_and_validation(): void
    {
        Event::fake([OrderStatusUpdated::class]);

        $kitchen = User::factory()->withRole('kitchen')->create();
        $table = Table::create(['name' => 'Bàn Bếp', 'status' => 'occupied', 'qr_token' => 'kds_tok_1']);
        $order = Order::create(['table_id' => $table->id, 'status' => 'active', 'total_amount' => 50000]);

        foreach (['cooking', 'ready', 'completed'] as $status) {
            $this->actingAs($kitchen)
                ->postJson(route('kitchen.update-status', $order), ['status' => $status])
                ->assertOk()
                ->assertJson(['success' => true, 'status' => $status]);

            $this->assertSame($status, $order->fresh()->status);
        }

        Event::assertDispatchedTimes(OrderStatusUpdated::class, 3);

        // Invalid status rejected
        $this->actingAs($kitchen)
            ->postJson(route('kitchen.update-status', $order), ['status' => 'invalid_status'])
            ->assertStatus(422);

        // Completed order cannot be reopened by stale Kitchen tab
        $this->actingAs($kitchen)
            ->postJson(route('kitchen.update-status', $order), ['status' => 'cooking'])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
        $this->assertSame('completed', $order->fresh()->status);

        // Cancelled order cannot be transitioned either
        $cancelledOrder = Order::create(['table_id' => $table->id, 'status' => 'cancelled', 'total_amount' => 25000]);
        $this->actingAs($kitchen)
            ->postJson(route('kitchen.update-status', $cancelledOrder), ['status' => 'cooking'])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
        $this->assertSame('cancelled', $cancelledOrder->fresh()->status);

        Event::assertDispatchedTimes(OrderStatusUpdated::class, 3);
    }

    public function test_shifts_open_double_open_guard_checkout_attachment_and_close_summary(): void
    {
        Event::fake([OrderStatusUpdated::class]);

        $cashier = User::factory()->withRole('cashier')->create();

        // Open first shift
        $this->actingAs($cashier)
            ->post(route('shifts.open'), ['starting_cash' => 500000])
            ->assertRedirect();

        $shift = Shift::first();
        $this->assertNotNull($shift);
        $this->assertNull($shift->ended_at);
        $this->assertEquals(500000.0, (float) $shift->starting_cash);

        // Second open attempt blocked while shift is open
        $this->actingAs($cashier)
            ->post(route('shifts.open'), ['starting_cash' => 100000])
            ->assertSessionHas('error');
        $this->assertSame(1, Shift::count());

        // Checkout attaches active shift_id and rotates QR token
        $category = Category::create(['name' => 'Cà phê', 'sort_order' => 1]);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Đen đá', 'price' => 25000, 'is_available' => true]);
        $oldToken = 'shift_old_qr_123';
        $table = Table::create(['name' => 'Bàn Ca', 'status' => 'occupied', 'qr_token' => $oldToken]);
        $order = Order::create(['table_id' => $table->id, 'status' => 'ready', 'total_amount' => 50000]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 2, 'price' => 25000, 'status' => 'pending']);

        $checkoutRes = $this->actingAs($cashier)
            ->post(route('cashier.checkout', $table), ['payment_method' => 'cash']);

        $invoice = Invoice::first();
        $this->assertNotNull($invoice);
        $checkoutRes->assertRedirect(route('cashier.invoice', $invoice->id));

        $this->assertSame($shift->id, $invoice->shift_id);
        $this->assertSame($cashier->id, $invoice->cashier_id);
        $this->assertEquals(50000.0, (float) $invoice->total);
        $this->assertSame('paid', $invoice->status);
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame('empty', $table->fresh()->status);
        $this->assertNotSame($oldToken, $table->fresh()->qr_token);

        // Old QR token now returns 404
        $this->get(route('menu.index', $oldToken))->assertNotFound();

        // Invoice page renders cashier name
        $this->actingAs($cashier)
            ->get(route('cashier.invoice', $invoice->id))
            ->assertOk()
            ->assertSee($cashier->name);

        // Close shift calculates total_sales from paid invoices
        $this->actingAs($cashier)
            ->post(route('shifts.close', $shift), ['ending_cash' => 550000])
            ->assertSessionHas('success');

        $shift->refresh();
        $this->assertNotNull($shift->ended_at);
        $this->assertEquals(50000.0, (float) $shift->total_sales);
        $this->assertEquals(550000.0, (float) $shift->ending_cash);

        // Closing already-closed shift fails gracefully
        $this->actingAs($cashier)
            ->post(route('shifts.close', $shift), ['ending_cash' => 550000])
            ->assertSessionHas('error');
    }

    public function test_cashier_merge_tables(): void
    {
        Event::fake([OrderStatusUpdated::class]);

        $cashier = User::factory()->withRole('cashier')->create();
        $category = Category::create(['name' => 'Cà phê', 'sort_order' => 1]);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Cà phê sữa', 'price' => 30000, 'is_available' => true]);

        $sourceTable = Table::create(['name' => 'Bàn Nguồn', 'status' => 'occupied', 'qr_token' => 'merge_src_old']);
        $targetTable = Table::create(['name' => 'Bàn Đích', 'status' => 'occupied', 'qr_token' => 'merge_tgt_old']);

        $sourceOrder = Order::create(['table_id' => $sourceTable->id, 'status' => 'active', 'total_amount' => 30000]);
        $targetOrder = Order::create(['table_id' => $targetTable->id, 'status' => 'cooking', 'total_amount' => 60000]);

        OrderItem::create(['order_id' => $sourceOrder->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => 30000, 'status' => 'pending']);
        OrderItem::create(['order_id' => $targetOrder->id, 'product_id' => $product->id, 'quantity' => 2, 'price' => 30000, 'status' => 'pending']);

        $this->actingAs($cashier)
            ->post(route('cashier.merge'), [
                'source_table_id' => $sourceTable->id,
                'target_table_id' => $targetTable->id,
            ])
            ->assertSessionHas('success');

        $this->assertSame('completed', $sourceOrder->fresh()->status);
        $this->assertEquals(0.0, (float) $sourceOrder->fresh()->total_amount);
        $this->assertSame('empty', $sourceTable->fresh()->status);
        $this->assertNotSame('merge_src_old', $sourceTable->fresh()->qr_token);

        $this->assertEquals(90000.0, (float) $targetOrder->fresh()->total_amount);
        $this->assertSame(2, $targetOrder->orderItems()->count());
        Event::assertDispatchedTimes(OrderStatusUpdated::class, 2);
    }

    public function test_cashier_split_table_partial_and_full_to_empty_and_occupied_tables(): void
    {
        Event::fake([OrderStatusUpdated::class]);

        $cashier = User::factory()->withRole('cashier')->create();
        $category = Category::create(['name' => 'Trà', 'sort_order' => 1]);
        $tea = Product::create(['category_id' => $category->id, 'name' => 'Trà đào', 'price' => 40000, 'is_available' => true]);

        $sourceTable = Table::create(['name' => 'Bàn A', 'status' => 'occupied', 'qr_token' => 'split_a_tok']);
        $emptyTarget = Table::create(['name' => 'Bàn B', 'status' => 'empty', 'qr_token' => 'split_b_tok']);
        $occupiedTarget = Table::create(['name' => 'Bàn C', 'status' => 'occupied', 'qr_token' => 'split_c_tok']);

        $sourceOrder = Order::create(['table_id' => $sourceTable->id, 'status' => 'active', 'total_amount' => 120000]);
        $sourceItem = OrderItem::create([
            'order_id' => $sourceOrder->id,
            'product_id' => $tea->id,
            'quantity' => 3,
            'price' => 40000,
            'status' => 'pending',
            'options_json' => [['id' => 1, 'name' => 'Size L', 'type' => 'size', 'price_adjustment' => 8000]],
        ]);

        $occupiedOrder = Order::create(['table_id' => $occupiedTarget->id, 'status' => 'active', 'total_amount' => 40000]);
        $foreignItem = OrderItem::create(['order_id' => $occupiedOrder->id, 'product_id' => $tea->id, 'quantity' => 1, 'price' => 40000, 'status' => 'pending']);

        // Reject cross-table IDOR (item belonging to another table's order)
        $this->actingAs($cashier)
            ->post(route('cashier.split-table', $sourceTable), [
                'target_table_id' => $emptyTarget->id,
                'items' => [['order_item_id' => $foreignItem->id, 'quantity' => 1]],
            ])
            ->assertSessionHas('error');

        // 1. Partial split: move 1 of 3 items from Bàn A -> empty Bàn B
        $this->actingAs($cashier)
            ->post(route('cashier.split-table', $sourceTable), [
                'target_table_id' => $emptyTarget->id,
                'items' => [['order_item_id' => $sourceItem->id, 'quantity' => 1]],
            ])
            ->assertSessionHas('success');

        $this->assertEquals(80000.0, (float) $sourceOrder->fresh()->total_amount);
        $this->assertSame(2, $sourceItem->fresh()->quantity);
        $this->assertSame('occupied', $sourceTable->fresh()->status);

        $this->assertSame('occupied', $emptyTarget->fresh()->status);
        $newTargetOrder = $emptyTarget->orders()->where('status', 'active')->first();
        $this->assertNotNull($newTargetOrder);
        $this->assertEquals(40000.0, (float) $newTargetOrder->total_amount);
        $this->assertSame(1, $newTargetOrder->orderItems()->first()->quantity);

        // 2. Full split of remaining 2 items from Bàn A -> occupied Bàn C closes Bàn A & rotates QR
        $this->actingAs($cashier)
            ->post(route('cashier.split-table', $sourceTable), [
                'target_table_id' => $occupiedTarget->id,
                'items' => [['order_item_id' => $sourceItem->id, 'quantity' => 2]],
            ])
            ->assertSessionHas('success');

        $this->assertSame('completed', $sourceOrder->fresh()->status);
        $this->assertEquals(0.0, (float) $sourceOrder->fresh()->total_amount);
        $this->assertSame('empty', $sourceTable->fresh()->status);
        $this->assertNotSame('split_a_tok', $sourceTable->fresh()->qr_token);
        $this->assertEquals(120000.0, (float) $occupiedOrder->fresh()->total_amount);
    }

    public function test_cashier_split_bill_partial_and_full_checkout_with_qr_rotation(): void
    {
        Event::fake([OrderStatusUpdated::class]);

        $cashier = User::factory()->withRole('cashier')->create();
        $shift = Shift::create(['user_id' => $cashier->id, 'started_at' => now(), 'starting_cash' => 200000, 'total_sales' => 0]);

        $category = Category::create(['name' => 'Bánh', 'sort_order' => 1]);
        $cake = Product::create(['category_id' => $category->id, 'name' => 'Tiramisu', 'price' => 50000, 'is_available' => true]);

        $oldToken = 'split_bill_qr_old';
        $table = Table::create(['name' => 'Bàn Tách Bill', 'status' => 'occupied', 'qr_token' => $oldToken]);
        $order = Order::create(['table_id' => $table->id, 'status' => 'active', 'total_amount' => 150000]);
        $item = OrderItem::create(['order_id' => $order->id, 'product_id' => $cake->id, 'quantity' => 3, 'price' => 50000, 'status' => 'pending']);

        // 1. Partial split-bill (1 of 3 items paid by card)
        $res1 = $this->actingAs($cashier)
            ->post(route('cashier.split-bill', $table), [
                'payment_method' => 'card',
                'items' => [['order_item_id' => $item->id, 'quantity' => 1]],
            ]);

        $invoice1 = Invoice::latest('id')->first();
        $res1->assertRedirect(route('cashier.invoice', $invoice1->id));
        $this->assertEquals(50000.0, (float) $invoice1->total);
        $this->assertSame('card', $invoice1->payment_method);
        $this->assertSame($shift->id, $invoice1->shift_id);

        // Source order stays open with 2 remaining items
        $this->assertSame('active', $order->fresh()->status);
        $this->assertEquals(100000.0, (float) $order->fresh()->total_amount);
        $this->assertSame('occupied', $table->fresh()->status);
        $this->assertSame($oldToken, $table->fresh()->qr_token);

        // 2. Full split-bill of remaining 2 items closes table & rotates QR
        $res2 = $this->actingAs($cashier)
            ->post(route('cashier.split-bill', $table), [
                'payment_method' => 'transfer',
                'items' => [['order_item_id' => $item->id, 'quantity' => 2]],
            ]);

        $invoice2 = Invoice::latest('id')->first();
        $res2->assertRedirect(route('cashier.invoice', $invoice2->id));
        $this->assertEquals(100000.0, (float) $invoice2->total);
        $this->assertSame('transfer', $invoice2->payment_method);

        $this->assertSame('completed', $order->fresh()->status);
        $this->assertEquals(0.0, (float) $order->fresh()->total_amount);
        $this->assertSame('empty', $table->fresh()->status);
        $this->assertNotSame($oldToken, $table->fresh()->qr_token);
        $this->get(route('menu.index', $oldToken))->assertNotFound();
    }
}
