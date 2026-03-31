<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\StatusReference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderEditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        StatusReference::create(['id' => 1, 'status_name' => 'รอยืนยันคำสั่งซื้อ']);
        StatusReference::create(['id' => 2, 'status_name' => 'ยืนยันคำสั่งซื้อ']);
        Product::create(['product_number' => 'SKU-001', 'name' => 'Widget A', 'price' => 100.00, 'stock_quantity' => 50]);
    }

    private function makeOrderWithDetail(User $user): OrderDetail
    {
        $order = Order::create([
            'order_number' => 'ORD-TEST-01',
            'user_id'      => $user->id,
            'status_id'    => 1,
        ]);
        return OrderDetail::create([
            'order_number'   => $order->order_number,
            'product_number' => 'SKU-001',
            'quantity'       => 3,
            'unit_price'     => 100.00,
        ]);
    }

    public function test_owner_can_update_order_detail_quantity(): void
    {
        $user   = User::factory()->create();
        $detail = $this->makeOrderWithDetail($user);
        $this->actingAs($user);

        $this->post('/orders/ORD-TEST-01/detail', [
            'product_number' => 'SKU-001',
            'quantity'       => 5,
        ])->assertRedirect();

        $this->assertDatabaseHas('order_details', ['id' => $detail->id, 'quantity' => 5]);
    }

    public function test_detail_is_deleted_when_quantity_is_zero(): void
    {
        $user   = User::factory()->create();
        $detail = $this->makeOrderWithDetail($user);
        $this->actingAs($user);

        $this->post('/orders/ORD-TEST-01/detail', [
            'product_number' => 'SKU-001',
            'quantity'       => 0,
        ])->assertRedirect();

        $this->assertDatabaseMissing('order_details', ['id' => $detail->id]);
    }

    public function test_non_owner_cannot_update_order_detail(): void
    {
        $owner    = User::factory()->create();
        $attacker = User::factory()->create();
        $this->makeOrderWithDetail($owner);
        $this->actingAs($attacker);

        $this->post('/orders/ORD-TEST-01/detail', [
            'product_number' => 'SKU-001',
            'quantity'       => 99,
        ])->assertStatus(403);
    }

    public function test_unauthenticated_user_cannot_update_order_detail(): void
    {
        $owner = User::factory()->create();
        $this->makeOrderWithDetail($owner);

        $this->post('/orders/ORD-TEST-01/detail', [
            'product_number' => 'SKU-001',
            'quantity'       => 2,
        ])->assertRedirect('/login');
    }
}
