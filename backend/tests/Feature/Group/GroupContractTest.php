<?php

namespace Tests\Feature\Group;

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupContractTest extends TestCase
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

    public function test_a_group_with_no_contract_returns_null(): void
    {
        [$group, $admin] = $this->groupWithAdminAndMember();

        $response = $this->actingAs($admin)->getJson("/api/groups/{$group->id}/contract");
        $response->assertOk();
        $this->assertEmpty($response->json());
    }

    public function test_a_regular_member_cannot_write_the_contract(): void
    {
        [$group, , $member] = $this->groupWithAdminAndMember();

        $this->actingAs($member)
            ->putJson("/api/groups/{$group->id}/contract", ['body' => 'Nada de peleas.'])
            ->assertForbidden();
    }

    public function test_creating_a_contract_notifies_members_but_not_the_author_who_auto_accepts(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();

        $this->actingAs($admin)
            ->putJson("/api/groups/{$group->id}/contract", ['body' => 'Nada de peleas.'])
            ->assertOk()
            ->assertJsonPath('version', 1)
            ->assertJsonPath('needs_acceptance', false);

        $this->assertDatabaseHas('app_notifications', ['user_id' => $member->id, 'type' => 'group.contract_updated']);
        $this->assertDatabaseMissing('app_notifications', ['user_id' => $admin->id, 'type' => 'group.contract_updated']);

        $this->actingAs($member)->getJson("/api/groups/{$group->id}/contract")
            ->assertOk()
            ->assertJsonPath('needs_acceptance', true);
    }

    public function test_a_member_can_accept_the_contract_and_then_no_longer_needs_to(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $this->actingAs($admin)->putJson("/api/groups/{$group->id}/contract", ['body' => 'Reglas.']);

        $this->actingAs($member)->postJson("/api/groups/{$group->id}/contract/accept")->assertOk();

        $this->actingAs($member)->getJson("/api/groups/{$group->id}/contract")
            ->assertOk()
            ->assertJsonPath('needs_acceptance', false);
    }

    public function test_updating_the_contract_makes_a_previously_accepting_member_need_to_accept_again(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $this->actingAs($admin)->putJson("/api/groups/{$group->id}/contract", ['body' => 'v1']);
        $this->actingAs($member)->postJson("/api/groups/{$group->id}/contract/accept");

        $this->actingAs($admin)
            ->putJson("/api/groups/{$group->id}/contract", ['body' => 'v2 — actualizado'])
            ->assertJsonPath('version', 2);

        $this->actingAs($member)->getJson("/api/groups/{$group->id}/contract")
            ->assertJsonPath('needs_acceptance', true)
            ->assertJsonPath('body', 'v2 — actualizado');
    }

    public function test_a_stranger_cannot_view_or_accept_the_contract(): void
    {
        [$group, $admin] = $this->groupWithAdminAndMember();
        $this->actingAs($admin)->putJson("/api/groups/{$group->id}/contract", ['body' => 'Reglas.']);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->getJson("/api/groups/{$group->id}/contract")->assertForbidden();
        $this->actingAs($stranger)->postJson("/api/groups/{$group->id}/contract/accept")->assertForbidden();
    }
}
