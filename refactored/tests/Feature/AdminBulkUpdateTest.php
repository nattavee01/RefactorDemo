<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\StatusReference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBulkUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        StatusReference::create(['id' => 1, 'status_name' => 'รอยืนยันคำสั่งซื้อ']);
        StatusReference::create(['id' => 2, 'status_name' => 'ยืนยันคำสั่งซื้อ']);
    }

    private function makeOrders(User $user, array $orderNumbers): void
    {
        foreach ($orderNumbers as $number) {
            Order::create(['order_number' => $number, 'user_id' => $user->id, 'status_id' => 1]);
        }
    }

    public function test_admin_can_bulk_approve_orders(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user  = User::factory()->create();
        $this->makeOrders($user, ['ORD-B01', 'ORD-B02', 'ORD-B03']);
        $this->actingAs($admin);

        $this->post('/admin/orders/bulk-approve', [
            'selected_orders' => ['ORD-B01', 'ORD-B02'],
        ])->assertRedirect();

        $this->assertDatabaseHas('orders', ['order_number' => 'ORD-B01', 'status_id' => 2]);
        $this->assertDatabaseHas('orders', ['order_number' => 'ORD-B02', 'status_id' => 2]);
        $this->assertDatabaseHas('orders', ['order_number' => 'ORD-B03', 'status_id' => 1]);
    }

    public function test_non_admin_cannot_bulk_approve(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->makeOrders($user, ['ORD-C01']);
        $this->actingAs($user);

        $this->post('/admin/orders/bulk-approve', [
            'selected_orders' => ['ORD-C01'],
        ])->assertStatus(403);
    }

    public function test_unauthenticated_user_cannot_access_bulk_update(): void
    {
        $user = User::factory()->create();
        $this->makeOrders($user, ['ORD-D01']);

        $this->post('/admin/orders/bulk-approve', [
            'selected_orders' => ['ORD-D01'],
        ])->assertRedirect('/login');
    }

    public function test_bulk_update_fails_with_empty_selection(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->post('/admin/orders/bulk-approve', ['selected_orders' => []])
             ->assertSessionHasErrors('selected_orders');
    }

    public function test_bulk_update_fails_when_order_does_not_exist(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->post('/admin/orders/bulk-approve', ['selected_orders' => ['ORD-NONEXISTENT']])
             ->assertSessionHasErrors('selected_orders.*');
    }
}
