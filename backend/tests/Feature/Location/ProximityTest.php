<?php

namespace Tests\Feature\Location;

use App\Models\Group;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProximityTest extends TestCase
{
    use RefreshDatabase;

    private function groupWithTwoMembers(): array
    {
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $group = Group::factory()->for($admin, 'creator')->create();
        $group->members()->attach($admin->id, ['role' => 'admin', 'joined_at' => now()]);
        $group->members()->attach($member->id, ['role' => 'member', 'joined_at' => now()]);

        return [$group, $admin, $member];
    }

    public function test_a_member_must_enable_sharing_before_posting_a_location(): void
    {
        [$group, $admin] = $this->groupWithTwoMembers();

        $this->actingAs($admin)
            ->postJson("/api/groups/{$group->id}/location", ['latitude' => 40.4168, 'longitude' => -3.7038])
            ->assertUnprocessable();
    }

    public function test_enabling_sharing_then_posting_a_location_succeeds(): void
    {
        [$group, $admin] = $this->groupWithTwoMembers();

        $this->actingAs($admin)
            ->patchJson("/api/groups/{$group->id}/location-sharing", ['enabled' => true])
            ->assertOk();

        $this->actingAs($admin)
            ->postJson("/api/groups/{$group->id}/location", ['latitude' => 40.4168, 'longitude' => -3.7038])
            ->assertOk();

        $this->assertDatabaseHas('group_members', [
            'group_id' => $group->id,
            'user_id' => $admin->id,
            'share_location' => true,
        ]);
    }

    public function test_two_members_within_500m_both_get_notified_once(): void
    {
        [$group, $admin, $member] = $this->groupWithTwoMembers();

        $this->actingAs($admin)->patchJson("/api/groups/{$group->id}/location-sharing", ['enabled' => true]);
        $this->actingAs($member)->patchJson("/api/groups/{$group->id}/location-sharing", ['enabled' => true]);

        // Roughly 155m apart (~0.0014 deg latitude) — inside the 200m band.
        $this->actingAs($admin)->postJson("/api/groups/{$group->id}/location", [
            'latitude' => 40.4168, 'longitude' => -3.7038,
        ])->assertOk();

        $this->actingAs($member)->postJson("/api/groups/{$group->id}/location", [
            'latitude' => 40.4182, 'longitude' => -3.7038,
        ])->assertOk();

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $admin->id,
            'type' => 'proximity.alert',
        ]);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $member->id,
            'type' => 'proximity.alert',
        ]);

        $adminNotification = Notification::where('user_id', $admin->id)->where('type', 'proximity.alert')->first();
        $this->assertSame($member->id, $adminNotification->payload['other_user_id']);
        $this->assertSame(200, $adminNotification->payload['band']);

        // A third ping at basically the same spot must not re-notify (dedupe).
        $this->actingAs($member)->postJson("/api/groups/{$group->id}/location", [
            'latitude' => 40.41821, 'longitude' => -3.7038,
        ])->assertOk();

        $this->assertSame(
            1,
            Notification::where('user_id', $admin->id)->where('type', 'proximity.alert')->count()
        );
    }

    public function test_closing_in_fires_a_new_alert_at_every_100m_band(): void
    {
        [$group, $admin, $member] = $this->groupWithTwoMembers();

        $this->actingAs($admin)->patchJson("/api/groups/{$group->id}/location-sharing", ['enabled' => true]);
        $this->actingAs($member)->patchJson("/api/groups/{$group->id}/location-sharing", ['enabled' => true]);

        $this->actingAs($admin)->postJson("/api/groups/{$group->id}/location", [
            'latitude' => 40.4168, 'longitude' => -3.7038,
        ]);

        // Each step is a little closer, one full band tighter than the last.
        // (Float array keys silently truncate to int in PHP, hence pairs, not a map.)
        $steps = [
            [0.0044, 500], // ~490m
            [0.0034, 400], // ~379m
            [0.0024, 300], // ~267m
            [0.0014, 200], // ~156m
            [0.0004, 100], // ~45m
        ];

        $expectedCount = 0;
        foreach ($steps as [$offset, $expectedBand]) {
            $this->actingAs($member)->postJson("/api/groups/{$group->id}/location", [
                'latitude' => 40.4168 + $offset, 'longitude' => -3.7038,
            ])->assertOk();

            $expectedCount++;
            $this->assertSame(
                $expectedCount,
                Notification::where('user_id', $admin->id)->where('type', 'proximity.alert')->count(),
                "expected {$expectedCount} notifications after closing in to the {$expectedBand}m band"
            );

            $latest = Notification::where('user_id', $admin->id)->where('type', 'proximity.alert')->latest('id')->first();
            $this->assertSame($expectedBand, $latest->payload['band']);
        }

        // Moving back out to ~490m is a move to a *farther* band — must not fire a new alert.
        $this->actingAs($member)->postJson("/api/groups/{$group->id}/location", [
            'latitude' => 40.4168 + 0.0044, 'longitude' => -3.7038,
        ])->assertOk();
        $this->assertSame(5, Notification::where('user_id', $admin->id)->where('type', 'proximity.alert')->count());
    }

    public function test_a_non_sharing_member_never_shows_up_for_others(): void
    {
        [$group, $admin, $member] = $this->groupWithTwoMembers();

        $this->actingAs($admin)->patchJson("/api/groups/{$group->id}/location-sharing", ['enabled' => true]);
        $this->actingAs($admin)->postJson("/api/groups/{$group->id}/location", [
            'latitude' => 40.4168, 'longitude' => -3.7038,
        ]);

        // $member never enables sharing.
        $response = $this->actingAs($member)->getJson("/api/groups/{$group->id}/locations");

        $response->assertOk()->assertJsonCount(1);
        $this->assertSame(0, Notification::where('type', 'proximity.alert')->count());
    }

    public function test_disabling_sharing_clears_the_last_known_location(): void
    {
        [$group, $admin] = $this->groupWithTwoMembers();

        $this->actingAs($admin)->patchJson("/api/groups/{$group->id}/location-sharing", ['enabled' => true]);
        $this->actingAs($admin)->postJson("/api/groups/{$group->id}/location", [
            'latitude' => 40.4168, 'longitude' => -3.7038,
        ]);

        $this->actingAs($admin)
            ->patchJson("/api/groups/{$group->id}/location-sharing", ['enabled' => false])
            ->assertOk();

        $this->assertDatabaseHas('group_members', [
            'group_id' => $group->id,
            'user_id' => $admin->id,
            'share_location' => false,
            'last_latitude' => null,
        ]);
    }

    public function test_a_stranger_cannot_see_or_post_group_locations(): void
    {
        [$group] = $this->groupWithTwoMembers();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->getJson("/api/groups/{$group->id}/locations")->assertForbidden();
        $this->actingAs($stranger)
            ->postJson("/api/groups/{$group->id}/location", ['latitude' => 1, 'longitude' => 1])
            ->assertForbidden();
    }
}
