<?php

namespace Tests\Feature\Counter;

use App\Models\Counter;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CountdownCounterTest extends TestCase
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

    public function test_an_admin_can_create_a_countdown_counter(): void
    {
        [$group, $admin] = $this->makeGroupWithAdminAndMember();

        $response = $this->actingAs($admin)->postJson("/api/groups/{$group->id}/counters", [
            'name' => 'Cuenta atrás al viaje',
            'type' => 'group',
            'target_at' => now()->addWeek()->toIso8601String(),
        ]);

        $response->assertCreated();
        $this->assertNotNull($response->json('target_at'));
    }

    public function test_a_countdown_cannot_target_the_past(): void
    {
        [$group, $admin] = $this->makeGroupWithAdminAndMember();

        $this->actingAs($admin)->postJson("/api/groups/{$group->id}/counters", [
            'name' => 'Ya pasado',
            'type' => 'group',
            'target_at' => now()->subDay()->toIso8601String(),
        ])->assertUnprocessable();
    }

    public function test_reading_a_finished_countdown_notifies_everyone_exactly_once(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();
        $counter = Counter::factory()->for($group)->for($admin, 'creator')->create([
            'type' => 'group',
            'target_at' => now()->addMinute(),
        ]);
        // Simulate time passing without touching the request's validation window.
        $counter->update(['target_at' => now()->subMinute()]);

        $this->actingAs($member)->getJson("/api/groups/{$group->id}/counters")->assertOk();

        $this->assertDatabaseHas('app_notifications', ['user_id' => $admin->id, 'type' => 'counter.countdown_finished']);
        $this->assertDatabaseHas('app_notifications', ['user_id' => $member->id, 'type' => 'counter.countdown_finished']);

        // Reading it again must not re-notify.
        $this->actingAs($member)->getJson("/api/groups/{$group->id}/counters")->assertOk();
        $this->assertSame(
            1,
            \App\Models\Notification::where('user_id', $member->id)->where('type', 'counter.countdown_finished')->count()
        );
    }

    public function test_a_non_countdown_counter_never_notifies(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();
        Counter::factory()->for($group)->for($admin, 'creator')->create(['type' => 'group', 'target_at' => null]);

        $this->actingAs($member)->getJson("/api/groups/{$group->id}/counters")->assertOk();

        $this->assertSame(0, \App\Models\Notification::where('type', 'counter.countdown_finished')->count());
    }
}
