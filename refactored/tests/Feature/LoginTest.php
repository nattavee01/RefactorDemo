<?php

namespace Tests\Feature;

use App\Models\StatusReference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        StatusReference::create(['id' => 1, 'status_name' => 'รอยืนยันคำสั่งซื้อ']);
        StatusReference::create(['id' => 2, 'status_name' => 'ยืนยันคำสั่งซื้อ']);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password'),
            'role'     => 'user',
        ]);

        $this->post('/login', [
            'email'    => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('products.index'));

        $this->assertAuthenticated();
    }

    public function test_admin_is_redirected_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'password' => bcrypt('password'),
            'role'     => 'admin',
        ]);

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
             ->assertRedirect(route('admin.orders.index'));
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $user = User::factory()->create(['password' => bcrypt('correct')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
             ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_too_many_attempts(): void
    {
        $user = User::factory()->create(['password' => bcrypt('correct')]);

        foreach (range(1, 6) as $_) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
             ->assertStatus(429);
    }

    public function test_session_id_is_regenerated_after_login(): void
    {
        $user   = User::factory()->create(['password' => bcrypt('password')]);
        $before = session()->getId();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertNotEquals($before, session()->getId());
    }
}
