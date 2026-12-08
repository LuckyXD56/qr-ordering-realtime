<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\Shift;
use App\Models\StockTransaction;
use App\Models\Table;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_options_categories_and_tables_crud_with_guards(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        // ProductOptions CRUD
        $this->actingAs($admin)->post(route('options.store'), [
            'name' => 'Size XL',
            'type' => 'size',
            'price_adjustment' => 12000,
            'is_available' => '1',
        ])->assertRedirect();

        $option = ProductOption::first();
        $this->assertNotNull($option);
        $this->assertTrue($option->is_available);

        $this->actingAs($admin)->put(route('options.update', $option), [
            'name' => 'Size L',
            'type' => 'size',
            'price_adjustment' => 8000,
            'is_available' => '0',
        ])->assertRedirect();
        $this->assertSame('Size L', $option->fresh()->name);
        $this->assertFalse($option->fresh()->is_available);

        $this->actingAs($admin)->delete(route('options.destroy', $option))->assertRedirect();
        $this->assertSame(0, ProductOption::count());

        // Categories CRUD + delete guard
        $this->actingAs($admin)->post(route('categories.store'), [
            'name' => 'Trà trái cây',
            'sort_order' => 2,
        ])->assertRedirect();

        $category = Category::first();
        $product = Product::create(['category_id' => $category->id, 'name' => 'Trà vải', 'price' => 35000, 'is_available' => true]);

        $this->actingAs($admin)->put(route('categories.update', $category), [
            'name' => 'Trà đặc biệt',
            'sort_order' => 1,
        ])->assertRedirect();
        $this->assertSame('Trà đặc biệt', $category->fresh()->name);
        $this->assertSame(1, $category->fresh()->sort_order);

        // Delete blocked while products exist
        $this->actingAs($admin)->delete(route('categories.destroy', $category))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        $product->delete();
        $this->actingAs($admin)->delete(route('categories.destroy', $category))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);

        // Tables CRUD + delete guard
        $this->actingAs($admin)->post(route('tables.store'), ['name' => 'Bàn VIP 1'])
            ->assertSessionHas('success');
        $table = Table::first();
        $this->assertSame(32, strlen($table->qr_token));

        $this->actingAs($admin)->put(route('tables.update', $table), ['name' => 'Bàn VIP 2'])
            ->assertSessionHas('success');
        $this->assertSame('Bàn VIP 2', $table->fresh()->name);

        // Table with order history cannot be deleted
        Order::create(['table_id' => $table->id, 'status' => 'completed', 'total_amount' => 0]);
        $this->actingAs($admin)->delete(route('tables.destroy', $table))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('tables', ['id' => $table->id]);

        // Fresh empty table without orders can be deleted
        $emptyTable = Table::create(['name' => 'Bàn Xóa Được', 'status' => 'empty', 'qr_token' => 'del_tok_123']);
        $this->actingAs($admin)->delete(route('tables.destroy', $emptyTable))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('tables', ['id' => $emptyTable->id]);
    }

    public function test_inventory_crud_adjust_and_negative_stock_guard(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)->post(route('inventory.store'), [
            'name' => 'Sữa đặc',
            'unit' => 'ml',
            'current_stock' => 100,
            'min_stock_alert' => 50,
        ])->assertSessionHas('success');

        $ingredient = Ingredient::first();
        $this->assertFalse($ingredient->isLowStock());

        // Import +50
        $this->actingAs($admin)->post(route('inventory.adjust', $ingredient), [
            'type' => 'import',
            'amount' => 50,
            'note' => 'Nhập sáng',
        ])->assertSessionHas('success');
        $this->assertEquals(150.0, (float) $ingredient->fresh()->current_stock);

        // Negative stock rejected
        $this->actingAs($admin)->post(route('inventory.adjust', $ingredient), [
            'type' => 'adjust',
            'amount' => -200,
            'note' => 'Kiểm kê sai',
        ])->assertSessionHas('error');
        $this->assertEquals(150.0, (float) $ingredient->fresh()->current_stock);

        // Valid negative adjustment bringing stock below min_stock_alert
        $this->actingAs($admin)->post(route('inventory.adjust', $ingredient), [
            'type' => 'adjust',
            'amount' => -110,
            'note' => 'Hao hụt',
        ])->assertSessionHas('success');
        $this->assertEquals(40.0, (float) $ingredient->fresh()->current_stock);
        $this->assertTrue($ingredient->fresh()->isLowStock());
        $this->assertSame(2, StockTransaction::where('ingredient_id', $ingredient->id)->count());

        // Near-zero adjustment (< 0.01) rejected without logging a StockTransaction
        $this->actingAs($admin)->post(route('inventory.adjust', $ingredient), [
            'type' => 'adjust',
            'amount' => '0.00',
            'note' => 'Zero test',
        ])->assertSessionHas('error');
        $this->assertSame(2, StockTransaction::where('ingredient_id', $ingredient->id)->count());

        // Update
        $this->actingAs($admin)->put(route('inventory.update', $ingredient), [
            'name' => 'Sữa đặc Ngôi Sao',
            'unit' => 'ml',
            'current_stock' => 40,
            'min_stock_alert' => 50,
        ])->assertSessionHas('success');
        $this->assertSame('Sữa đặc Ngôi Sao', $ingredient->fresh()->name);

        // Destroy blocked when ingredient has StockTransaction history
        $this->actingAs($admin)->delete(route('inventory.destroy', $ingredient))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('ingredients', ['id' => $ingredient->id]);

        // Destroy blocked when ingredient is referenced in a product recipe (BOM)
        $category = Category::create(['name' => 'Test BOM', 'sort_order' => 1]);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Món BOM', 'price' => 30000, 'is_available' => true]);
        $bomIngredient = Ingredient::create(['name' => 'Trà xanh', 'unit' => 'g', 'current_stock' => 200, 'min_stock_alert' => 20]);
        $product->ingredients()->attach($bomIngredient->id, ['quantity_required' => 10]);

        $this->actingAs($admin)->delete(route('inventory.destroy', $bomIngredient))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('ingredients', ['id' => $bomIngredient->id]);

        // Unused ingredient can be deleted cleanly
        $unusedIngredient = Ingredient::create(['name' => 'Nguyên liệu dư', 'unit' => 'g', 'current_stock' => 10, 'min_stock_alert' => 5]);
        $this->actingAs($admin)->delete(route('inventory.destroy', $unusedIngredient))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('ingredients', ['id' => $unusedIngredient->id]);
    }

    public function test_product_crud_syncs_options_and_bom_and_cleans_up_image_on_destroy(): void
    {
        Storage::fake('public');

        $admin = User::factory()->withRole('admin')->create();
        $category = Category::create(['name' => 'Cà phê', 'sort_order' => 1]);
        $option = ProductOption::create(['name' => 'Size L', 'type' => 'size', 'price_adjustment' => 8000, 'is_available' => true]);
        $ingredient = Ingredient::create(['name' => 'Cà phê bột', 'unit' => 'g', 'current_stock' => 500, 'min_stock_alert' => 50]);

        $image = UploadedFile::fake()->image('phin.jpg', 200, 200);

        $this->actingAs($admin)->post(route('products.store'), [
            'category_id' => $category->id,
            'name' => 'Cà phê Phin',
            'description' => 'Đậm đà',
            'price' => 25000,
            'is_available' => '1',
            'image' => $image,
            'option_ids' => [$option->id],
            'ingredients' => [
                ['ingredient_id' => $ingredient->id, 'quantity_required' => 25],
            ],
        ])->assertRedirect(route('products.index'));

        $product = Product::first();
        $this->assertNotNull($product);
        $this->assertNotNull($product->image);
        Storage::disk('public')->assertExists($product->image);
        $this->assertTrue($product->options->contains($option));
        $this->assertEquals(25.0, (float) $product->ingredients->first()->pivot->quantity_required);

        $storedPath = $product->image;

        // Destroy cleans up stored image
        $this->actingAs($admin)->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing($storedPath);
    }

    public function test_reports_filter_paid_invoices_date_hourly_breakdown_shifts_and_low_stock(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $cashier = User::factory()->withRole('cashier')->create();
        $category = Category::create(['name' => 'Cà phê', 'sort_order' => 1]);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Americano', 'price' => 35000, 'is_available' => true]);
        $table = Table::create(['name' => 'Bàn Report', 'status' => 'empty', 'qr_token' => 'rep_tok_1']);

        Ingredient::create(['name' => 'Đá viên', 'unit' => 'g', 'current_stock' => 10, 'min_stock_alert' => 20]);
        Ingredient::create(['name' => 'Đường', 'unit' => 'g', 'current_stock' => 500, 'min_stock_alert' => 50]);

        $shift = Shift::create([
            'user_id' => $cashier->id,
            'started_at' => Carbon::parse('2026-12-01 07:00:00'),
            'starting_cash' => 300000,
            'total_sales' => 0,
        ]);

        // Paid card invoice at 09:30 on 2026-12-01 (70,000)
        $orderPaid = Order::create(['table_id' => $table->id, 'status' => 'completed', 'total_amount' => 70000]);
        OrderItem::create(['order_id' => $orderPaid->id, 'product_id' => $product->id, 'quantity' => 2, 'price' => 35000, 'status' => 'served']);
        $paidInvoice = Invoice::create([
            'order_id' => $orderPaid->id,
            'cashier_id' => $cashier->id,
            'shift_id' => $shift->id,
            'subtotal' => 70000,
            'tax' => 0,
            'total' => 70000,
            'payment_method' => 'card',
            'status' => 'paid',
        ]);
        $paidInvoice->forceFill(['created_at' => Carbon::parse('2026-12-01 09:30:00')])->save();

        // Unpaid/refunded invoice on same day MUST be excluded from revenue & counts
        $orderRefunded = Order::create(['table_id' => $table->id, 'status' => 'completed', 'total_amount' => 105000]);
        $refundedInvoice = Invoice::create([
            'order_id' => $orderRefunded->id,
            'cashier_id' => $cashier->id,
            'shift_id' => $shift->id,
            'subtotal' => 105000,
            'tax' => 0,
            'total' => 105000,
            'payment_method' => 'cash',
            'status' => 'refunded',
        ]);
        $refundedInvoice->forceFill(['created_at' => Carbon::parse('2026-12-01 14:15:00')])->save();

        $response = $this->actingAs($admin)->get(route('reports.index', ['date' => '2026-12-01']));
        $response->assertOk();
        $response->assertSee('Thẻ');

        $response->assertViewHas('selectedDate', '2026-12-01');
        $response->assertViewHas('todayRevenue', 70000.0);
        $response->assertViewHas('todayOrders', 1);
        $response->assertViewHas('lowStockCount', 1);

        $hourlyLabels = $response->viewData('hourlyLabels');
        $hourlyRevenue = $response->viewData('hourlyRevenue');
        $hourlyOrders = $response->viewData('hourlyOrders');

        $this->assertCount(24, $hourlyLabels);
        $this->assertSame('00:00', $hourlyLabels[0]);
        $this->assertSame('23:00', $hourlyLabels[23]);
        $this->assertEquals(70000.0, $hourlyRevenue[9]);
        $this->assertSame(1, $hourlyOrders[9]);
        $this->assertEquals(0.0, $hourlyRevenue[14]);
        $this->assertSame(0, $hourlyOrders[14]);

        $activeShift = $response->viewData('activeShift');
        $this->assertNotNull($activeShift);
        $this->assertEquals(70000.0, (float) $activeShift->paid_sales_sum);
    }
}
