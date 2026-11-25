<?php

namespace Tests\Feature\Fine;

use App\Models\Fine;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FineTest extends TestCase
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

    public function test_a_member_can_fine_another_member_but_not_themselves(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();

        $this->actingAs($member)
            ->postJson("/api/groups/{$group->id}/fines", ['user_id' => $admin->id, 'reason' => 'Llegar tarde'])
            ->assertCreated()
            ->assertJsonPath('status', 'pendiente');

        $this->actingAs($member)
            ->postJson("/api/groups/{$group->id}/fines", ['user_id' => $member->id, 'reason' => 'Autoacuso'])
            ->assertStatus(422);
    }

    public function test_only_the_accused_can_accept_their_fine(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();
        $fine = Fine::create([
            'group_id' => $group->id,
            'user_id' => $member->id,
            'created_by' => $admin->id,
            'reason' => 'Llegar tarde',
        ]);

        $this->actingAs($admin)
            ->postJson("/api/fines/{$fine->id}/accept")
            ->assertForbidden();

        $this->actingAs($member)
            ->postJson("/api/fines/{$fine->id}/accept")
            ->assertOk()
            ->assertJsonPath('status', 'aceptada');
    }

    public function test_appealing_a_fine_creates_a_group_vote(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();
        $fine = Fine::create([
            'group_id' => $group->id,
            'user_id' => $member->id,
            'created_by' => $admin->id,
            'reason' => 'Llegar tarde',
        ]);

        $response = $this->actingAs($member)->postJson("/api/fines/{$fine->id}/appeal")->assertOk();

        $this->assertEquals('apelada', $response->json('status'));
        $this->assertNotNull($response->json('vote_id'));
        $this->assertDatabaseHas('votes', ['context_type' => 'fine_appeal', 'context_id' => $fine->id]);
    }

    public function test_a_fine_appeal_vote_resolves_and_updates_the_fine(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();
        $fine = Fine::create([
            'group_id' => $group->id,
            'user_id' => $member->id,
            'created_by' => $admin->id,
            'reason' => 'Llegar tarde',
        ]);

        $this->actingAs($member)->postJson("/api/fines/{$fine->id}/appeal");
        $fine->refresh();

        $this->actingAs($admin)->postJson("/api/votes/{$fine->vote_id}/respond", ['option_index' => 1]);

        \App\Models\Vote::where('id', $fine->vote_id)->update(['expires_at' => now()->subMinute()]);

        $this->actingAs($admin)->getJson("/api/votes/{$fine->vote_id}");

        $this->assertEquals('anulada', $fine->fresh()->status);
    }
}
