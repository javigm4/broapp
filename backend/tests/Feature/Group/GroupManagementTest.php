<?php

namespace Tests\Feature\Group;

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_group_makes_the_creator_its_admin(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/groups', [
            'name' => 'Los de siempre',
        ]);

        $response->assertCreated()->assertJsonPath('name', 'Los de siempre');

        $group = Group::first();
        $this->assertDatabaseHas('group_members', [
            'group_id' => $group->id,
            'user_id' => $user->id,
            'role' => 'admin',
        ]);
    }

    public function test_creating_a_group_generates_a_unique_invite_code(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/groups', ['name' => 'Peña']);

        $response->assertCreated();
        $this->assertNotNull($response->json('invite.code'));
    }

    public function test_a_user_can_join_a_group_via_invite_code(): void
    {
        $admin = User::factory()->create();
        $group = Group::factory()->for($admin, 'creator')->create();
        $group->members()->attach($admin->id, ['role' => 'admin', 'joined_at' => now()]);
        $invite = $group->invite()->create([
            'code' => 'JOINCODE1',
            'created_by' => $admin->id,
        ]);

        $newcomer = User::factory()->create();

        $response = $this->actingAs($newcomer)->postJson('/api/groups/join', [
            'code' => 'joincode1',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('group_members', [
            'group_id' => $group->id,
            'user_id' => $newcomer->id,
            'role' => 'member',
        ]);
    }

    public function test_joining_with_an_expired_code_fails(): void
    {
        $admin = User::factory()->create();
        $group = Group::factory()->for($admin, 'creator')->create();
        $group->members()->attach($admin->id, ['role' => 'admin', 'joined_at' => now()]);
        $group->invite()->create([
            'code' => 'EXPIREDCOD',
            'created_by' => $admin->id,
            'expires_at' => now()->subHour(),
        ]);

        $newcomer = User::factory()->create();

        $this->actingAs($newcomer)
            ->postJson('/api/groups/join', ['code' => 'EXPIREDCOD'])
            ->assertNotFound();
    }

    public function test_only_an_admin_can_regenerate_the_invite_code(): void
    {
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $group = Group::factory()->for($admin, 'creator')->create();
        $group->members()->attach($admin->id, ['role' => 'admin', 'joined_at' => now()]);
        $group->members()->attach($member->id, ['role' => 'member', 'joined_at' => now()]);
        $group->invite()->create(['code' => 'OLDCODE1', 'created_by' => $admin->id]);

        $this->actingAs($member)
            ->postJson("/api/groups/{$group->id}/invite/regenerate")
            ->assertForbidden();

        $this->actingAs($admin)
            ->postJson("/api/groups/{$group->id}/invite/regenerate")
            ->assertOk();

        $this->assertNotEquals('OLDCODE1', $group->invite()->first()->code);
    }

    public function test_the_last_admin_cannot_leave_without_promoting_someone_else(): void
    {
        $admin = User::factory()->create();
        $group = Group::factory()->for($admin, 'creator')->create();
        $group->members()->attach($admin->id, ['role' => 'admin', 'joined_at' => now()]);

        $this->actingAs($admin)
            ->deleteJson("/api/groups/{$group->id}/members/{$admin->id}")
            ->assertUnprocessable();
    }
}
