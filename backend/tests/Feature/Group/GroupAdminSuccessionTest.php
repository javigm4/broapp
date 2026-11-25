<?php

namespace Tests\Feature\Group;

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupAdminSuccessionTest extends TestCase
{
    use RefreshDatabase;

    private function makeGroup(User $creator): Group
    {
        $group = Group::factory()->for($creator, 'creator')->create(['super_admin_id' => $creator->id]);
        $group->members()->attach($creator->id, ['role' => 'admin', 'promoted_at' => now(), 'joined_at' => now()]);

        return $group;
    }

    public function test_creating_a_group_via_the_api_sets_the_creator_as_supreme_admin(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/groups', ['name' => 'Los de siempre']);

        $response->assertCreated()->assertJsonPath('super_admin_id', $user->id);
    }

    public function test_an_admin_can_promote_a_member_to_admin(): void
    {
        $creator = User::factory()->create();
        $group = $this->makeGroup($creator);
        $member = User::factory()->create();
        $group->members()->attach($member->id, ['role' => 'member', 'joined_at' => now()]);

        $this->actingAs($creator)
            ->patchJson("/api/groups/{$group->id}/members/{$member->id}", ['role' => 'admin'])
            ->assertOk()
            ->assertJsonPath('role', 'admin')
            ->assertJsonPath('promoted_by', $creator->id);
    }

    public function test_an_admin_can_demote_another_admin(): void
    {
        $creator = User::factory()->create();
        $group = $this->makeGroup($creator);
        $otherAdmin = User::factory()->create();
        $group->members()->attach($otherAdmin->id, ['role' => 'admin', 'promoted_by' => $creator->id, 'promoted_at' => now(), 'joined_at' => now()]);

        $this->actingAs($creator)
            ->patchJson("/api/groups/{$group->id}/members/{$otherAdmin->id}", ['role' => 'member'])
            ->assertOk()
            ->assertJsonPath('role', 'member')
            ->assertJsonPath('promoted_by', null);
    }

    public function test_the_supreme_admin_cannot_be_demoted_by_another_admin(): void
    {
        $creator = User::factory()->create();
        $group = $this->makeGroup($creator);
        $otherAdmin = User::factory()->create();
        $group->members()->attach($otherAdmin->id, ['role' => 'admin', 'promoted_by' => $creator->id, 'promoted_at' => now(), 'joined_at' => now()]);

        $this->actingAs($otherAdmin)
            ->patchJson("/api/groups/{$group->id}/members/{$creator->id}", ['role' => 'member'])
            ->assertUnprocessable();

        $this->assertDatabaseHas('group_members', [
            'group_id' => $group->id,
            'user_id' => $creator->id,
            'role' => 'admin',
        ]);
    }

    public function test_the_supreme_admin_cannot_be_kicked_by_another_admin(): void
    {
        $creator = User::factory()->create();
        $group = $this->makeGroup($creator);
        $otherAdmin = User::factory()->create();
        $group->members()->attach($otherAdmin->id, ['role' => 'admin', 'promoted_by' => $creator->id, 'promoted_at' => now(), 'joined_at' => now()]);

        $this->actingAs($otherAdmin)
            ->deleteJson("/api/groups/{$group->id}/members/{$creator->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('group_members', [
            'group_id' => $group->id,
            'user_id' => $creator->id,
        ]);
    }

    public function test_when_the_supreme_admin_leaves_the_title_passes_to_the_first_admin_they_promoted(): void
    {
        $creator = User::factory()->create();
        $group = $this->makeGroup($creator);

        $firstPromoted = User::factory()->create();
        $group->members()->attach($firstPromoted->id, [
            'role' => 'admin', 'promoted_by' => $creator->id, 'promoted_at' => now()->subDay(), 'joined_at' => now()->subDay(),
        ]);

        $secondPromoted = User::factory()->create();
        $group->members()->attach($secondPromoted->id, [
            'role' => 'admin', 'promoted_by' => $creator->id, 'promoted_at' => now(), 'joined_at' => now(),
        ]);

        $this->actingAs($creator)
            ->deleteJson("/api/groups/{$group->id}/members/{$creator->id}")
            ->assertOk();

        $this->assertEquals($firstPromoted->id, $group->fresh()->super_admin_id);
    }

    public function test_when_the_supreme_admin_leaves_and_promoted_no_one_the_longest_serving_admin_succeeds(): void
    {
        $creator = User::factory()->create();
        $group = $this->makeGroup($creator);

        $laterAdmin = User::factory()->create();
        $group->members()->attach($laterAdmin->id, [
            'role' => 'admin', 'promoted_by' => null, 'promoted_at' => now(), 'joined_at' => now(),
        ]);

        $earlierAdmin = User::factory()->create();
        $group->members()->attach($earlierAdmin->id, [
            'role' => 'admin', 'promoted_by' => null, 'promoted_at' => now()->subWeek(), 'joined_at' => now()->subWeek(),
        ]);

        $this->actingAs($creator)
            ->deleteJson("/api/groups/{$group->id}/members/{$creator->id}")
            ->assertOk();

        $this->assertEquals($earlierAdmin->id, $group->fresh()->super_admin_id);
    }

    public function test_the_supreme_admin_must_promote_someone_before_leaving_if_they_are_the_only_admin(): void
    {
        $creator = User::factory()->create();
        $group = $this->makeGroup($creator);

        $this->actingAs($creator)
            ->deleteJson("/api/groups/{$group->id}/members/{$creator->id}")
            ->assertUnprocessable();

        $this->assertEquals($creator->id, $group->fresh()->super_admin_id);
    }
}
