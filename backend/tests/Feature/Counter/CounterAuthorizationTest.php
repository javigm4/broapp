<?php

namespace Tests\Feature\Counter;

use App\Models\Counter;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CounterAuthorizationTest extends TestCase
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

    public function test_a_stranger_cannot_list_counters_of_a_group_they_do_not_belong_to(): void
    {
        [$group] = $this->makeGroupWithAdminAndMember();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->getJson("/api/groups/{$group->id}/counters")
            ->assertForbidden();
    }

    public function test_only_an_admin_can_create_a_group_counter(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();

        $this->actingAs($member)
            ->postJson("/api/groups/{$group->id}/counters", ['name' => 'Cervezas', 'type' => 'group'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->postJson("/api/groups/{$group->id}/counters", ['name' => 'Cervezas', 'type' => 'group'])
            ->assertCreated()
            ->assertJsonPath('name', 'Cervezas');
    }

    public function test_an_individual_counter_requires_a_subject_who_is_a_member(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();
        $outsider = User::factory()->create();

        $this->actingAs($admin)
            ->postJson("/api/groups/{$group->id}/counters", [
                'name' => 'Multas',
                'type' => 'individual',
                'subject_user_id' => $outsider->id,
            ])
            ->assertStatus(422);
    }

    public function test_any_member_can_log_an_entry_and_streak_updates(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();
        $counter = Counter::factory()->for($group)->for($member, 'creator')->create(['type' => 'group']);

        $response = $this->actingAs($member)
            ->postJson("/api/counters/{$counter->id}/entries", ['amount' => 2]);

        $response->assertCreated()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('streak', 1);

        $response = $this->actingAs($admin)
            ->postJson("/api/counters/{$counter->id}/entries", ['amount' => 2]);

        $response->assertCreated()
            ->assertJsonPath('total', 4)
            ->assertJsonPath('streak', 1);
    }

    public function test_a_stranger_cannot_log_an_entry(): void
    {
        [$group, $admin] = $this->makeGroupWithAdminAndMember();
        $stranger = User::factory()->create();
        $counter = Counter::factory()->for($group)->for($admin, 'creator')->create(['type' => 'group']);

        $this->actingAs($stranger)
            ->postJson("/api/counters/{$counter->id}/entries", [])
            ->assertForbidden();
    }

    public function test_only_an_admin_can_delete_a_counter(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();
        $otherMember = User::factory()->create();
        $group->members()->attach($otherMember->id, ['role' => 'member', 'joined_at' => now()]);
        $counter = Counter::factory()->for($group)->for($member, 'creator')->create(['type' => 'group']);

        $this->actingAs($otherMember)
            ->deleteJson("/api/counters/{$counter->id}")
            ->assertForbidden();

        $this->actingAs($admin)
            ->deleteJson("/api/counters/{$counter->id}")
            ->assertOk();
    }
}
