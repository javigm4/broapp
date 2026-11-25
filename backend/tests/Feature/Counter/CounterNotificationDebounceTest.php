<?php

namespace Tests\Feature\Counter;

use App\Jobs\FlushCounterNotification;
use App\Models\Counter;
use App\Models\Group;
use App\Models\User;
use App\Services\NotificationDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class CounterNotificationDebounceTest extends TestCase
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

    public function test_rapid_entries_only_notify_once_with_the_net_amount(): void
    {
        Bus::fake();

        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();
        $counter = Counter::factory()->for($group)->for($member, 'creator')->create(['type' => 'group']);

        // Three quick "sumar" clicks (+1 each) should each schedule a flush,
        // but only the last one (highest version) should end up notifying.
        $this->actingAs($admin)->postJson("/api/counters/{$counter->id}/entries", ['amount' => 1]);
        $this->actingAs($admin)->postJson("/api/counters/{$counter->id}/entries", ['amount' => 1]);
        $this->actingAs($admin)->postJson("/api/counters/{$counter->id}/entries", ['amount' => 1]);

        Bus::assertDispatched(FlushCounterNotification::class, 3);

        $dispatcher = app(NotificationDispatcher::class);

        // Stale jobs (version 1 and 2) must be no-ops.
        (new FlushCounterNotification($counter->id, $admin->id, 1))->handle($dispatcher);
        (new FlushCounterNotification($counter->id, $admin->id, 2))->handle($dispatcher);
        $this->assertDatabaseCount('app_notifications', 0);

        // The latest job (version 3) fires with the net amount (+3).
        (new FlushCounterNotification($counter->id, $admin->id, 3))->handle($dispatcher);

        $this->assertDatabaseHas('app_notifications', [
            'type' => 'counter.entry_logged',
        ]);
        $this->assertDatabaseCount('app_notifications', 1);

        $notification = \App\Models\Notification::first();
        $this->assertEquals(3, $notification->payload['amount']);
        $this->assertEquals($admin->name, $notification->payload['actor_name']);
    }

    public function test_subtracting_from_a_counter_lowers_the_total(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();
        $counter = Counter::factory()->for($group)->for($member, 'creator')->create(['type' => 'group']);

        $this->actingAs($admin)->postJson("/api/counters/{$counter->id}/entries", ['amount' => 5]);

        $response = $this->actingAs($admin)
            ->postJson("/api/counters/{$counter->id}/entries", ['amount' => -2])
            ->assertCreated();

        $this->assertEquals(3, $response->json('total'));
    }
}
