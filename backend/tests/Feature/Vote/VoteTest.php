<?php

namespace Tests\Feature\Vote;

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoteTest extends TestCase
{
    use RefreshDatabase;

    private function makeGroupWithAdminAndMember(): array
    {
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $group = Group::factory()->for($admin, 'creator')->create();
        $group->members()->attach($admin->id, ['role' => 'admin', 'joined_at' => now()]);
        $group->members()->attach($member->id, ['role' => 'member', 'joined_at' => now()]);

        return [$group, $admin, $member];
    }

    public function test_a_stranger_cannot_view_group_votes(): void
    {
        [$group] = $this->makeGroupWithAdminAndMember();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->getJson("/api/groups/{$group->id}/votes")
            ->assertForbidden();
    }

    /**
     * Only an admin can CREATE a vote (VotePolicy::manageContent), but once it exists any group
     * member can respond to it (VotePolicy::respond only checks membership) — a poll is for the
     * whole group to answer, not just admins. This test previously asserted the member's respond
     * attempt should be forbidden too, which never matched VotePolicy's actual (and correct) rule.
     */
    public function test_only_an_admin_can_create_a_vote_but_any_member_can_respond(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();

        $this->actingAs($member)
            ->postJson("/api/groups/{$group->id}/votes", [
                'question' => '¿Pizza o sushi?',
                'options' => ['Pizza', 'Sushi'],
            ])
            ->assertForbidden();

        $vote = $this->actingAs($admin)
            ->postJson("/api/groups/{$group->id}/votes", [
                'question' => '¿Pizza o sushi?',
                'options' => ['Pizza', 'Sushi'],
            ])
            ->assertCreated()
            ->json();

        $this->actingAs($member)
            ->postJson("/api/votes/{$vote['id']}/respond", ['option_index' => 1])
            ->assertOk()
            ->assertJsonPath('my_response', 1)
            ->assertJsonPath('tally.1', 1);

        $this->actingAs($admin)
            ->postJson("/api/votes/{$vote['id']}/respond", ['option_index' => 1])
            ->assertOk()
            ->assertJsonPath('my_response', 1)
            ->assertJsonPath('tally.1', 2);
    }

    public function test_creating_a_vote_notifies_other_group_members(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();

        $this->actingAs($admin)->postJson("/api/groups/{$group->id}/votes", [
            'question' => '¿Pizza o sushi?',
            'options' => ['Pizza', 'Sushi'],
        ])->assertCreated();

        $this->assertDatabaseHas('app_notifications', ['user_id' => $member->id, 'type' => 'vote.created']);
        $this->assertDatabaseMissing('app_notifications', ['user_id' => $admin->id, 'type' => 'vote.created']);
    }

    public function test_vote_notification_payload_includes_group_and_vote_context(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();

        $response = $this->actingAs($admin)->postJson("/api/groups/{$group->id}/votes", [
            'question' => '¿Pizza o sushi?',
            'options' => ['Pizza', 'Sushi'],
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $member->id,
            'type' => 'vote.created',
        ]);

        $notification = \App\Models\Notification::query()
            ->where('user_id', $member->id)
            ->where('type', 'vote.created')
            ->firstOrFail();

        $this->assertSame($group->id, $notification->payload['group_id']);
        $this->assertNotNull($notification->payload['vote_id']);
    }

    public function test_voting_twice_replaces_the_previous_response(): void
    {
        [$group, $admin] = $this->makeGroupWithAdminAndMember();
        $vote = $this->actingAs($admin)
            ->postJson("/api/groups/{$group->id}/votes", ['question' => '¿A o B?', 'options' => ['A', 'B']])
            ->json();

        $this->actingAs($admin)->postJson("/api/votes/{$vote['id']}/respond", ['option_index' => 0]);
        $response = $this->actingAs($admin)->postJson("/api/votes/{$vote['id']}/respond", ['option_index' => 1]);

        $response->assertJsonPath('tally.0', 0)->assertJsonPath('tally.1', 1);
        $this->assertDatabaseCount('vote_responses', 1);
    }

    public function test_cannot_respond_to_an_expired_vote(): void
    {
        [$group, $admin] = $this->makeGroupWithAdminAndMember();
        $vote = $this->actingAs($admin)
            ->postJson("/api/groups/{$group->id}/votes", [
                'question' => '¿A o B?',
                'options' => ['A', 'B'],
                'expires_at' => now()->addMinute(),
            ])
            ->json();

        \App\Models\Vote::where('id', $vote['id'])->update(['expires_at' => now()->subMinute()]);

        $this->actingAs($admin)
            ->postJson("/api/votes/{$vote['id']}/respond", ['option_index' => 0])
            ->assertForbidden();
    }
}
