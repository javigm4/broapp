<?php

namespace Tests\Feature\Group;

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function makeGroupWithAdmin(): array
    {
        $admin = User::factory()->create();
        $group = Group::factory()->for($admin, 'creator')->create();
        $group->members()->attach($admin->id, ['role' => 'admin', 'joined_at' => now()]);

        return [$group, $admin];
    }

    public function test_a_stranger_cannot_view_a_group_they_do_not_belong_to(): void
    {
        [$group] = $this->makeGroupWithAdmin();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->getJson("/api/groups/{$group->id}")
            ->assertForbidden();
    }

    public function test_a_stranger_cannot_list_members_of_a_group_they_do_not_belong_to(): void
    {
        [$group] = $this->makeGroupWithAdmin();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->getJson("/api/groups/{$group->id}/members")
            ->assertForbidden();
    }

    public function test_a_member_cannot_update_group_settings(): void
    {
        [$group, $admin] = $this->makeGroupWithAdmin();
        $member = User::factory()->create();
        $group->members()->attach($member->id, ['role' => 'member', 'joined_at' => now()]);

        $this->actingAs($member)
            ->patchJson("/api/groups/{$group->id}", ['name' => 'Nuevo nombre'])
            ->assertForbidden();
    }

    public function test_a_member_cannot_kick_another_member(): void
    {
        [$group, $admin] = $this->makeGroupWithAdmin();
        $memberA = User::factory()->create();
        $memberB = User::factory()->create();
        $group->members()->attach($memberA->id, ['role' => 'member', 'joined_at' => now()]);
        $group->members()->attach($memberB->id, ['role' => 'member', 'joined_at' => now()]);

        $this->actingAs($memberA)
            ->deleteJson("/api/groups/{$group->id}/members/{$memberB->id}")
            ->assertForbidden();
    }

    public function test_a_member_can_leave_the_group_voluntarily(): void
    {
        [$group, $admin] = $this->makeGroupWithAdmin();
        $member = User::factory()->create();
        $group->members()->attach($member->id, ['role' => 'member', 'joined_at' => now()]);

        $this->actingAs($member)
            ->deleteJson("/api/groups/{$group->id}/members/{$member->id}")
            ->assertOk();

        $this->assertDatabaseMissing('group_members', [
            'group_id' => $group->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_an_admin_can_kick_a_member(): void
    {
        [$group, $admin] = $this->makeGroupWithAdmin();
        $member = User::factory()->create();
        $group->members()->attach($member->id, ['role' => 'member', 'joined_at' => now()]);

        $this->actingAs($admin)
            ->deleteJson("/api/groups/{$group->id}/members/{$member->id}")
            ->assertOk();
    }

    public function test_group_detail_exposes_the_viewers_own_role(): void
    {
        [$group, $admin] = $this->makeGroupWithAdmin();
        $member = User::factory()->create();
        $group->members()->attach($member->id, ['role' => 'member', 'joined_at' => now()]);

        $this->actingAs($admin)
            ->getJson("/api/groups/{$group->id}")
            ->assertOk()
            ->assertJsonPath('pivot.role', 'admin');

        $this->actingAs($member)
            ->getJson("/api/groups/{$group->id}")
            ->assertOk()
            ->assertJsonPath('pivot.role', 'member');
    }

    public function test_only_an_admin_can_set_a_members_nickname(): void
    {
        [$group, $admin] = $this->makeGroupWithAdmin();
        $member = User::factory()->create();
        $group->members()->attach($member->id, ['role' => 'member', 'joined_at' => now()]);

        $this->actingAs($member)
            ->patchJson("/api/groups/{$group->id}/members/{$member->id}/nickname", ['nickname' => 'El Pesado'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patchJson("/api/groups/{$group->id}/members/{$member->id}/nickname", ['nickname' => 'El Pesado'])
            ->assertOk()
            ->assertJsonPath('nickname', 'El Pesado');

        $this->assertDatabaseHas('group_members', [
            'group_id' => $group->id,
            'user_id' => $member->id,
            'nickname' => 'El Pesado',
        ]);
    }

    public function test_a_user_only_sees_groups_they_belong_to_in_the_index(): void
    {
        [$groupA, $adminA] = $this->makeGroupWithAdmin();
        [$groupB, $adminB] = $this->makeGroupWithAdmin();

        $response = $this->actingAs($adminA)->getJson('/api/groups');

        $response->assertOk()->assertJsonCount(1);
        $this->assertEquals($groupA->id, $response->json('0.id'));
    }
}
