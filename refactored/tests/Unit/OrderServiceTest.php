<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Models\Product;
use App\Models\StatusReference;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        StatusReference::create(['id' => 1, 'status_name' => 'รอยืนยันคำสั่งซื้อ']);
        StatusReference::create(['id' => 2, 'status_name' => 'ยืนยันคำสั่งซื้อ']);
    }

    private function productWithStock(string $sku, int $stock, float $price = 100.0): Product
    {
        return Product::create([
            'product_number' => $sku,
            'name'           => 'Product ' . $sku,
            'price'          => $price,
            'stock_quantity' => $stock,
        ]);
    }

    public function test_create_order_returns_order_instance(): void
    {
        $user    = User::factory()->create();
        $service = new OrderService();
        $this->productWithStock('SKU-001', 10);

        $order = $service->createOrder($user, [
            ['product_number' => 'SKU-001', 'quantity' => 2],
        ]);

        $this->assertInstanceOf(Order::class, $order);
    }

    public function test_create_order_decrements_stock(): void
    {
        $user    = User::factory()->create();
        $service = new OrderService();
        $this->productWithStock('SKU-002', 10);

        $service->createOrder($user, [
            ['product_number' => 'SKU-002', 'quantity' => 4],
        ]);

        $this->assertDatabaseHas('products', ['product_number' => 'SKU-002', 'stock_quantity' => 6]);
    }

    public function test_create_order_snapshots_unit_price(): void
    {
        $user    = User::factory()->create();
        $service = new OrderService();
        $this->productWithStock('SKU-003', 10, 250.00);

        $order  = $service->createOrder($user, [['product_number' => 'SKU-003', 'quantity' => 1]]);
        $detail = $order->orderDetails()->first();

        $this->assertEquals(250.00, (float) $detail->unit_price);
    }

    public function test_create_order_throws_validation_exception_when_stock_insufficient(): void
    {
        $this->expectException(ValidationException::class);
        $user    = User::factory()->create();
        $service = new OrderService();
        $this->productWithStock('SKU-004', 2);

        $service->createOrder($user, [['product_number' => 'SKU-004', 'quantity' => 5]]);
    }

    public function test_create_order_throws_validation_exception_for_zero_stock(): void
    {
        $this->expectException(ValidationException::class);
        $user    = User::factory()->create();
        $service = new OrderService();
        $this->productWithStock('SKU-005', 0);

        $service->createOrder($user, [['product_number' => 'SKU-005', 'quantity' => 1]]);
    }

    public function test_create_order_generates_string_order_number(): void
    {
        $user    = User::factory()->create();
        $service = new OrderService();
        $this->productWithStock('SKU-006', 10);

        $order = $service->createOrder($user, [['product_number' => 'SKU-006', 'quantity' => 1]]);

        $this->assertIsString($order->order_number);
        $this->assertGreaterThanOrEqual(6, strlen($order->order_number));
    }

    public function test_create_order_does_not_change_stock_on_failure(): void
    {
        $user    = User::factory()->create();
        $service = new OrderService();
        $this->productWithStock('SKU-007', 1);

        try {
            $service->createOrder($user, [['product_number' => 'SKU-007', 'quantity' => 99]]);
        } catch (ValidationException) {
        }

        $this->assertDatabaseHas('products', ['product_number' => 'SKU-007', 'stock_quantity' => 1]);
    }

    public function test_save_shipping_address_updates_address(): void
    {
        $user  = User::factory()->create();
        $order = Order::create(['order_number' => 'ORD-SVC-01', 'user_id' => $user->id, 'status_id' => 1]);
        (new OrderService())->saveShippingAddress($order, '99 Main Street');

        $this->assertDatabaseHas('orders', ['order_number' => 'ORD-SVC-01', 'shipping_address' => '99 Main Street']);
    }

    public function test_save_shipping_address_does_not_change_status(): void
    {
        $user  = User::factory()->create();
        $order = Order::create(['order_number' => 'ORD-SVC-02', 'user_id' => $user->id, 'status_id' => 1]);
        (new OrderService())->saveShippingAddress($order, 'Any Address');

        $this->assertEquals(1, Order::find('ORD-SVC-02')->status_id);
    }

    public function test_bulk_approve_sets_status_to_2(): void
    {
        $user = User::factory()->create();
        foreach (['ORD-BLK-01', 'ORD-BLK-02'] as $num) {
            Order::create(['order_number' => $num, 'user_id' => $user->id, 'status_id' => 1]);
        }

        $count = (new OrderService())->bulkApprove(['ORD-BLK-01', 'ORD-BLK-02']);

        $this->assertEquals(2, $count);
        $this->assertDatabaseHas('orders', ['order_number' => 'ORD-BLK-01', 'status_id' => 2]);
        $this->assertDatabaseHas('orders', ['order_number' => 'ORD-BLK-02', 'status_id' => 2]);
    }

    public function test_bulk_approve_returns_zero_when_no_orders_match(): void
    {
        $count = (new OrderService())->bulkApprove(['ORD-NONEXISTENT']);
        $this->assertEquals(0, $count);
    }
}
