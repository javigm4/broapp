<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_update_their_name_and_phone(): void
    {
        $user = User::factory()->create(['name' => 'Old Name', 'phone' => null]);

        $this->actingAs($user)
            ->patchJson('/api/auth/me', ['name' => 'New Name', 'phone' => '+34600123456'])
            ->assertOk()
            ->assertJsonPath('name', 'New Name')
            ->assertJsonPath('phone', '+34600123456');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'New Name', 'phone' => '+34600123456']);
    }

    public function test_phone_can_be_cleared(): void
    {
        $user = User::factory()->create(['phone' => '+34600123456']);

        $this->actingAs($user)
            ->patchJson('/api/auth/me', ['phone' => null])
            ->assertOk()
            ->assertJsonPath('phone', null);
    }

    public function test_an_invalid_phone_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patchJson('/api/auth/me', ['phone' => 'not-a-phone!!'])
            ->assertUnprocessable();
    }
}
