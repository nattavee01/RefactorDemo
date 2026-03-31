<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_valid_data(): void
    {
        $this->post('/register', [
            'email'                 => 'new@example.com',
            'first_name'            => 'Test',
            'last_name'             => 'User',
            'phone'                 => '0812345678',
            'password'              => 'Secret@1234',
            'password_confirmation' => 'Secret@1234',
        ])->assertRedirect('/login');

        $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
    }

    public function test_password_is_stored_as_bcrypt_hash(): void
    {
        $this->post('/register', [
            'email'                 => 'hash@example.com',
            'first_name'            => 'Hash',
            'last_name'             => 'Check',
            'phone'                 => '0812345678',
            'password'              => 'Secret@1234',
            'password_confirmation' => 'Secret@1234',
        ]);

        $user = User::where('email', 'hash@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('Secret@1234', $user->password));
        $this->assertNotEquals('Secret@1234', $user->password);
    }

    public function test_registration_fails_when_email_already_taken(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/register', [
            'email'                 => 'taken@example.com',
            'first_name'            => 'Dup',
            'last_name'             => 'User',
            'phone'                 => '0812345678',
            'password'              => 'Secret@1234',
            'password_confirmation' => 'Secret@1234',
        ])->assertSessionHasErrors('email');
    }

    public function test_registration_fails_when_passwords_do_not_match(): void
    {
        $this->post('/register', [
            'email'                 => 'pw@example.com',
            'first_name'            => 'A',
            'last_name'             => 'B',
            'phone'                 => '0812345678',
            'password'              => 'Secret@1234',
            'password_confirmation' => 'Different@9',
        ])->assertSessionHasErrors('password');
    }

    public function test_registration_fails_when_password_too_short(): void
    {
        $this->post('/register', [
            'email'                 => 'short@example.com',
            'first_name'            => 'A',
            'last_name'             => 'B',
            'phone'                 => '0812345678',
            'password'              => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');
    }

    public function test_default_role_is_user(): void
    {
        $this->post('/register', [
            'email'                 => 'role@example.com',
            'first_name'            => 'Role',
            'last_name'             => 'Test',
            'phone'                 => '0812345678',
            'password'              => 'Secret@1234',
            'password_confirmation' => 'Secret@1234',
        ]);

        $user = User::where('email', 'role@example.com')->first();
        $this->assertEquals('user', $user->role);
    }
}
