<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_register_with_valid_data(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Diego',
            'email' => 'diego@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'birthdate' => now()->subYears(20)->toDateString(),
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'token']);

        $this->assertDatabaseHas('users', ['email' => 'diego@example.com']);

        $user = User::where('email', 'diego@example.com')->first();
        $this->assertTrue(password_verify('password123', $user->password));
    }

    public function test_registration_requires_matching_password_confirmation(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Diego',
            'email' => 'diego@example.com',
            'password' => 'password123',
            'password_confirmation' => 'nope',
            'birthdate' => now()->subYears(20)->toDateString(),
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_registration_rejects_underage_users(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Diego',
            'email' => 'diego@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'birthdate' => now()->subYears(10)->toDateString(),
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('birthdate');
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'diego@example.com']);

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Diego',
            'email' => 'diego@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'birthdate' => now()->subYears(20)->toDateString(),
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_the_returned_token_can_be_used_to_call_authenticated_endpoints(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Diego',
            'email' => 'diego@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'birthdate' => now()->subYears(20)->toDateString(),
        ]);

        $token = $response->json('token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('email', 'diego@example.com');
    }
}
