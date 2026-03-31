<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\StatusReference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCreationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        StatusReference::create(['id' => 1, 'status_name' => 'รอยืนยันคำสั่งซื้อ']);
        StatusReference::create(['id' => 2, 'status_name' => 'ยืนยันคำสั่งซื้อ']);
        Product::create(['product_number' => 'SKU-001', 'name' => 'Widget A', 'price' => 100.00, 'stock_quantity' => 10]);
        Product::create(['product_number' => 'SKU-002', 'name' => 'Widget B', 'price' => 200.00, 'stock_quantity' => 0]);
    }

    public function test_authenticated_user_can_create_order(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/orders', [
            'product_number' => ['SKU-001'],
            'quantity'       => [2],
        ])->assertRedirect();

        $this->assertDatabaseHas('orders', ['user_id' => $user->id]);
        $this->assertDatabaseHas('order_details', ['product_number' => 'SKU-001', 'quantity' => 2]);
    }

    public function test_stock_is_decremented_after_order(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/orders', ['product_number' => ['SKU-001'], 'quantity' => [3]]);

        $this->assertDatabaseHas('products', ['product_number' => 'SKU-001', 'stock_quantity' => 7]);
    }

    public function test_unit_price_is_snapshotted_at_order_time(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/orders', ['product_number' => ['SKU-001'], 'quantity' => [1]]);

        $this->assertDatabaseHas('order_details', ['product_number' => 'SKU-001', 'unit_price' => 100.00]);
    }

    public function test_order_fails_when_stock_insufficient(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/orders', ['product_number' => ['SKU-001'], 'quantity' => [99]])
             ->assertRedirect();

        $this->assertDatabaseMissing('orders', ['user_id' => $user->id]);
    }

    public function test_order_fails_for_out_of_stock_product(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/orders', ['product_number' => ['SKU-002'], 'quantity' => [1]])
             ->assertRedirect();

        $this->assertDatabaseMissing('order_details', ['product_number' => 'SKU-002']);
    }

    public function test_order_number_is_a_string(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/orders', ['product_number' => ['SKU-001'], 'quantity' => [1]]);

        $order = Order::where('user_id', $user->id)->first();
        $this->assertNotNull($order);
        $this->assertIsString($order->order_number);
        $this->assertGreaterThanOrEqual(6, strlen($order->order_number));
    }

    public function test_unauthenticated_user_cannot_create_order(): void
    {
        $this->post('/orders', ['product_number' => ['SKU-001'], 'quantity' => [1]])
             ->assertRedirect('/login');
    }
}
