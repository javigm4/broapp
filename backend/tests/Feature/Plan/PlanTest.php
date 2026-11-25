<?php

namespace Tests\Feature\Plan;

use App\Models\Group;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanTest extends TestCase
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

    public function test_an_admin_can_create_a_plan(): void
    {
        [$group, $admin] = $this->groupWithAdminAndMember();

        $response = $this->actingAs($admin)->postJson("/api/groups/{$group->id}/plans", [
            'title' => 'Cena de grupo',
            'location' => 'Casa de Diego',
            'starts_at' => now()->addDays(3)->toIso8601String(),
        ]);

        $response->assertCreated()->assertJsonPath('title', 'Cena de grupo');
        $this->assertDatabaseHas('plans', ['group_id' => $group->id, 'title' => 'Cena de grupo']);
    }

    public function test_a_regular_member_cannot_create_a_plan(): void
    {
        [$group, , $member] = $this->groupWithAdminAndMember();

        $this->actingAs($member)->postJson("/api/groups/{$group->id}/plans", [
            'title' => 'Cena de grupo',
            'starts_at' => now()->addDays(3)->toIso8601String(),
        ])->assertForbidden();
    }

    public function test_a_plan_cannot_start_in_the_past(): void
    {
        [$group, $admin] = $this->groupWithAdminAndMember();

        $this->actingAs($admin)->postJson("/api/groups/{$group->id}/plans", [
            'title' => 'Cena de grupo',
            'starts_at' => now()->subDay()->toIso8601String(),
        ])->assertUnprocessable();
    }

    public function test_any_member_can_list_the_groups_plans(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        Plan::factory()->for($group)->for($admin, 'creator')->create(['starts_at' => now()->addDay()]);

        $this->actingAs($member)->getJson("/api/groups/{$group->id}/plans")
            ->assertOk()
            ->assertJsonCount(1);
    }

    public function test_a_stranger_cannot_list_or_create_plans(): void
    {
        [$group] = $this->groupWithAdminAndMember();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->getJson("/api/groups/{$group->id}/plans")->assertForbidden();
        $this->actingAs($stranger)->postJson("/api/groups/{$group->id}/plans", [
            'title' => 'Colarme',
            'starts_at' => now()->addDay()->toIso8601String(),
        ])->assertForbidden();
    }

    public function test_only_an_admin_can_update_or_delete_a_plan(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $plan = Plan::factory()->for($group)->for($admin, 'creator')->create(['starts_at' => now()->addDay()]);

        $this->actingAs($member)->patchJson("/api/plans/{$plan->id}", ['title' => 'Cambiado'])->assertForbidden();
        $this->actingAs($member)->deleteJson("/api/plans/{$plan->id}")->assertForbidden();

        $this->actingAs($admin)->patchJson("/api/plans/{$plan->id}", ['title' => 'Cambiado'])
            ->assertOk()->assertJsonPath('title', 'Cambiado');
        $this->actingAs($admin)->deleteJson("/api/plans/{$plan->id}")->assertOk();
        $this->assertDatabaseMissing('plans', ['id' => $plan->id]);
    }

    public function test_a_member_can_get_a_signed_ics_link_and_download_a_valid_calendar_file(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $plan = Plan::factory()->for($group)->for($admin, 'creator')->create([
            'title' => 'Cena de grupo',
            'location' => 'Casa de Diego',
            'starts_at' => '2026-10-01 20:00:00',
            'ends_at' => '2026-10-01 23:00:00',
        ]);

        $linkResponse = $this->actingAs($member)->getJson("/api/plans/{$plan->id}/ics-link")->assertOk();
        $url = $linkResponse->json('url');
        $this->assertNotEmpty($url);

        $icsResponse = $this->get($url);
        $icsResponse->assertOk();
        $icsResponse->assertHeader('Content-Type', 'text/calendar; charset=utf-8');

        $body = $icsResponse->getContent();
        $this->assertStringContainsString('BEGIN:VCALENDAR', $body);
        $this->assertStringContainsString('SUMMARY:Cena de grupo', $body);
        $this->assertStringContainsString('LOCATION:Casa de Diego', $body);
        $this->assertStringContainsString('DTSTART:20261001T200000Z', $body);
        $this->assertStringContainsString('DTEND:20261001T230000Z', $body);
    }

    public function test_the_ics_link_is_rejected_once_tampered_with(): void
    {
        [$group, $admin] = $this->groupWithAdminAndMember();
        $plan = Plan::factory()->for($group)->for($admin, 'creator')->create(['starts_at' => now()->addDay()]);

        $this->get("/api/plans/{$plan->id}/ics?signature=not-a-real-signature")->assertForbidden();
    }

    public function test_a_non_member_cannot_get_an_ics_link(): void
    {
        [$group, $admin] = $this->groupWithAdminAndMember();
        $stranger = User::factory()->create();
        $plan = Plan::factory()->for($group)->for($admin, 'creator')->create(['starts_at' => now()->addDay()]);

        $this->actingAs($stranger)->getJson("/api/plans/{$plan->id}/ics-link")->assertForbidden();
    }
}
