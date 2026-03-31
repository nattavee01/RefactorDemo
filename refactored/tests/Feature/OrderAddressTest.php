<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\StatusReference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderAddressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        StatusReference::create(['id' => 1, 'status_name' => 'รอยืนยันคำสั่งซื้อ']);
        StatusReference::create(['id' => 2, 'status_name' => 'ยืนยันคำสั่งซื้อ']);
    }

    public function test_owner_can_save_shipping_address(): void
    {
        $user = User::factory()->create();
        Order::create(['order_number' => 'ORD-ADDR-01', 'user_id' => $user->id, 'status_id' => 1]);
        $this->actingAs($user);

        $this->post('/orders/ORD-ADDR-01/address', [
            'shipping_address' => '123 Test Street, Bangkok 10100',
        ])->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'order_number'     => 'ORD-ADDR-01',
            'shipping_address' => '123 Test Street, Bangkok 10100',
        ]);
    }

    public function test_saving_address_does_not_change_status_id(): void
    {
        $user = User::factory()->create();
        Order::create(['order_number' => 'ORD-ADDR-02', 'user_id' => $user->id, 'status_id' => 1]);
        $this->actingAs($user);

        $this->post('/orders/ORD-ADDR-02/address', ['shipping_address' => 'Some Address']);

        $this->assertEquals(1, Order::find('ORD-ADDR-02')->status_id);
    }

    public function test_non_owner_cannot_save_shipping_address(): void
    {
        $owner    = User::factory()->create();
        $attacker = User::factory()->create();
        Order::create(['order_number' => 'ORD-ADDR-03', 'user_id' => $owner->id, 'status_id' => 1]);
        $this->actingAs($attacker);

        $this->post('/orders/ORD-ADDR-03/address', [
            'shipping_address' => 'Hacker Address',
        ])->assertStatus(403);
    }

    public function test_shipping_address_is_required(): void
    {
        $user = User::factory()->create();
        Order::create(['order_number' => 'ORD-ADDR-04', 'user_id' => $user->id, 'status_id' => 1]);
        $this->actingAs($user);

        $this->post('/orders/ORD-ADDR-04/address', ['shipping_address' => ''])
             ->assertSessionHasErrors('shipping_address');
    }
}
