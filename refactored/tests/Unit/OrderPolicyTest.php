<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Models\StatusReference;
use App\Models\User;
use App\Policies\OrderPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        StatusReference::create(['id' => 1, 'status_name' => 'รอยืนยันคำสั่งซื้อ']);
    }

    private function makeOrder(User $owner): Order
    {
        return Order::create([
            'order_number' => 'ORD-POL-' . uniqid(),
            'user_id'      => $owner->id,
            'status_id'    => 1,
        ]);
    }

    public function test_update_returns_true_for_order_owner(): void
    {
        $user   = User::factory()->create();
        $order  = $this->makeOrder($user);
        $policy = new OrderPolicy();

        $this->assertTrue($policy->update($user, $order));
    }

    public function test_update_returns_false_for_non_owner(): void
    {
        $owner    = User::factory()->create();
        $stranger = User::factory()->create();
        $order    = $this->makeOrder($owner);
        $policy   = new OrderPolicy();

        $this->assertFalse($policy->update($stranger, $order));
    }

    public function test_save_address_returns_true_for_order_owner(): void
    {
        $user   = User::factory()->create();
        $order  = $this->makeOrder($user);
        $policy = new OrderPolicy();

        $this->assertTrue($policy->saveAddress($user, $order));
    }

    public function test_save_address_returns_false_for_non_owner(): void
    {
        $owner    = User::factory()->create();
        $stranger = User::factory()->create();
        $order    = $this->makeOrder($owner);
        $policy   = new OrderPolicy();

        $this->assertFalse($policy->saveAddress($stranger, $order));
    }
}
