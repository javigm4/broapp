<?php

namespace Tests\Feature\Group;

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupWallpaperTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_set_the_group_wallpaper(): void
    {
        $admin = User::factory()->create();
        $group = Group::factory()->for($admin, 'creator')->create();
        $group->members()->attach($admin->id, ['role' => 'admin', 'joined_at' => now()]);

        $response = $this->actingAs($admin)->patchJson("/api/groups/{$group->id}", [
            'wallpaper_url' => 'https://example.com/wallpapers/party.jpg',
        ]);

        $response->assertOk()->assertJsonPath('wallpaper_url', 'https://example.com/wallpapers/party.jpg');
        $this->assertDatabaseHas('groups', [
            'id' => $group->id,
            'wallpaper_url' => 'https://example.com/wallpapers/party.jpg',
        ]);
    }

    public function test_an_admin_can_remove_the_group_wallpaper(): void
    {
        $admin = User::factory()->create();
        $group = Group::factory()->for($admin, 'creator')->create(['wallpaper_url' => 'https://example.com/old.jpg']);
        $group->members()->attach($admin->id, ['role' => 'admin', 'joined_at' => now()]);

        $response = $this->actingAs($admin)->patchJson("/api/groups/{$group->id}", [
            'wallpaper_url' => null,
        ]);

        $response->assertOk()->assertJsonPath('wallpaper_url', null);
    }

    public function test_a_regular_member_cannot_set_the_group_wallpaper(): void
    {
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $group = Group::factory()->for($admin, 'creator')->create();
        $group->members()->attach($admin->id, ['role' => 'admin', 'joined_at' => now()]);
        $group->members()->attach($member->id, ['role' => 'member', 'joined_at' => now()]);

        $this->actingAs($member)
            ->patchJson("/api/groups/{$group->id}", ['wallpaper_url' => 'https://example.com/hack.jpg'])
            ->assertForbidden();
    }

    public function test_a_member_can_hide_the_wallpaper_for_themselves_only(): void
    {
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $group = Group::factory()->for($admin, 'creator')->create(['wallpaper_url' => 'https://example.com/party.jpg']);
        $group->members()->attach($admin->id, ['role' => 'admin', 'joined_at' => now()]);
        $group->members()->attach($member->id, ['role' => 'member', 'joined_at' => now()]);

        $response = $this->actingAs($member)
            ->patchJson("/api/groups/{$group->id}/wallpaper-visibility", ['hidden' => true]);

        $response->assertOk()->assertJsonPath('hide_wallpaper', true);

        $this->assertDatabaseHas('group_members', [
            'group_id' => $group->id,
            'user_id' => $member->id,
            'hide_wallpaper' => true,
        ]);
        $this->assertDatabaseHas('group_members', [
            'group_id' => $group->id,
            'user_id' => $admin->id,
            'hide_wallpaper' => false,
        ]);

        $this->assertSame(
            'https://example.com/party.jpg',
            $group->fresh()->wallpaper_url,
        );
    }

    public function test_a_non_member_cannot_change_their_wallpaper_visibility(): void
    {
        $admin = User::factory()->create();
        $outsider = User::factory()->create();
        $group = Group::factory()->for($admin, 'creator')->create();
        $group->members()->attach($admin->id, ['role' => 'admin', 'joined_at' => now()]);

        $this->actingAs($outsider)
            ->patchJson("/api/groups/{$group->id}/wallpaper-visibility", ['hidden' => true])
            ->assertForbidden();
    }
}
