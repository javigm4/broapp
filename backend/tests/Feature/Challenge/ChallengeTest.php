<?php

namespace Tests\Feature\Challenge;

use App\Models\Challenge;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChallengeTest extends TestCase
{
    use RefreshDatabase;

    private function groupWithAdminAndMember(): array
    {
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $group = Group::factory()->for($admin, 'creator')->create();
        $group->members()->attach($admin->id, ['role' => 'admin', 'joined_at' => now()]);
        $group->members()->attach($member->id, ['role' => 'member', 'joined_at' => now()]);

        return [$group, $admin, $member];
    }

    public function test_only_an_admin_can_create_a_challenge(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();

        $this->actingAs($member)->postJson("/api/groups/{$group->id}/challenges", [
            'title' => 'Bebete 5 cervezas seguidas',
            'karma_reward' => 40,
        ])->assertForbidden();

        $this->actingAs($admin)->postJson("/api/groups/{$group->id}/challenges", [
            'title' => 'Bebete 5 cervezas seguidas',
            'karma_reward' => 40,
            'target_user_id' => $member->id,
        ])->assertCreated()->assertJsonPath('karma_reward', 40)->assertJsonPath('status', 'pending');
    }

    public function test_completing_a_targeted_challenge_awards_karma_to_its_target(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $challenge = Challenge::factory()->for($group)->for($admin, 'creator')->create([
            'karma_reward' => 40,
            'target_user_id' => $member->id,
        ]);

        // The target completes their own challenge — not the admin.
        $this->actingAs($member)->postJson("/api/challenges/{$challenge->id}/complete")
            ->assertOk()
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('completer.id', $member->id);

        $this->assertDatabaseHas('group_members', [
            'group_id' => $group->id,
            'user_id' => $member->id,
            'karma_points' => 40,
        ]);
    }

    public function test_completing_a_general_challenge_requires_choosing_who_did_it(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $challenge = Challenge::factory()->for($group)->for($admin, 'creator')->create([
            'karma_reward' => 20,
            'target_user_id' => null,
        ]);

        $this->actingAs($admin)->postJson("/api/challenges/{$challenge->id}/complete")->assertUnprocessable();

        $this->actingAs($admin)
            ->postJson("/api/challenges/{$challenge->id}/complete", ['completed_by' => $member->id])
            ->assertOk()
            ->assertJsonPath('completer.id', $member->id);

        $this->assertDatabaseHas('group_members', [
            'group_id' => $group->id,
            'user_id' => $member->id,
            'karma_points' => 20,
        ]);
    }

    public function test_a_challenge_cannot_be_completed_twice(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $challenge = Challenge::factory()->for($group)->for($admin, 'creator')->create([
            'target_user_id' => $member->id,
        ]);

        $this->actingAs($member)->postJson("/api/challenges/{$challenge->id}/complete")->assertOk();
        $this->actingAs($member)->postJson("/api/challenges/{$challenge->id}/complete")->assertUnprocessable();
    }

    public function test_the_admin_cannot_complete_someone_elses_targeted_challenge(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $challenge = Challenge::factory()->for($group)->for($admin, 'creator')->create(['target_user_id' => $member->id]);

        $this->actingAs($admin)->postJson("/api/challenges/{$challenge->id}/complete")->assertForbidden();
    }

    public function test_a_different_member_cannot_complete_someone_elses_targeted_challenge(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $other = User::factory()->create();
        $group->members()->attach($other->id, ['role' => 'member', 'joined_at' => now()]);
        $challenge = Challenge::factory()->for($group)->for($admin, 'creator')->create(['target_user_id' => $member->id]);

        $this->actingAs($other)->postJson("/api/challenges/{$challenge->id}/complete")->assertForbidden();
    }

    public function test_creating_and_completing_a_challenge_notifies_other_group_members(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();

        $createResponse = $this->actingAs($admin)->postJson("/api/groups/{$group->id}/challenges", [
            'title' => 'Bebete 5 cervezas seguidas',
            'karma_reward' => 40,
            'target_user_id' => $member->id,
        ]);

        $createResponse->assertCreated();
        $this->assertDatabaseHas('app_notifications', ['user_id' => $member->id, 'type' => 'challenge.created']);
        $this->assertDatabaseMissing('app_notifications', ['user_id' => $admin->id, 'type' => 'challenge.created']);

        $challengeId = $createResponse->json('id');
        $this->actingAs($member)->postJson("/api/challenges/{$challengeId}/complete")->assertOk();

        $this->assertDatabaseHas('app_notifications', ['user_id' => $admin->id, 'type' => 'challenge.completed']);
        $this->assertDatabaseMissing('app_notifications', ['user_id' => $member->id, 'type' => 'challenge.completed']);
    }

    public function test_creating_a_challenge_also_posts_it_to_the_feed(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();

        $this->actingAs($admin)->postJson("/api/groups/{$group->id}/challenges", [
            'title' => 'Bebete 5 cervezas seguidas',
            'karma_reward' => 40,
            'target_user_id' => $member->id,
        ])->assertCreated();

        $this->assertDatabaseHas('posts', [
            'group_id' => $group->id,
            'user_id' => $admin->id,
        ]);

        $this->actingAs($member)
            ->getJson("/api/groups/{$group->id}/posts")
            ->assertOk()
            ->assertJsonFragment(['body' => "🎯 Nuevo reto para {$member->name}: Bebete 5 cervezas seguidas"]);
    }

    public function test_challenge_responses_include_each_members_group_nickname(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $group->memberships()->where('user_id', $member->id)->update(['nickname' => 'Motete']);

        $response = $this->actingAs($admin)->postJson("/api/groups/{$group->id}/challenges", [
            'title' => 'Bebete 5 cervezas seguidas',
            'karma_reward' => 40,
            'target_user_id' => $member->id,
        ])->assertCreated();

        $response->assertJsonPath('target.nickname', 'Motete');
    }
}
