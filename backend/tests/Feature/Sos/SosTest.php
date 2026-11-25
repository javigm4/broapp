<?php

namespace Tests\Feature\Sos;

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SosTest extends TestCase
{
    use RefreshDatabase;

    private function makeGroupWithMembers(): array
    {
        $caller = User::factory()->create();
        $group = Group::factory()->for($caller, 'creator')->create(['super_admin_id' => $caller->id]);
        $group->members()->attach($caller->id, ['role' => 'admin', 'joined_at' => now()]);

        return [$caller, $group];
    }

    public function test_sos_calls_the_nearest_member_who_shares_location_and_has_a_phone(): void
    {
        [$caller, $group] = $this->makeGroupWithMembers();

        $far = User::factory()->create(['phone' => '+34600000001']);
        $group->members()->attach($far->id, [
            'role' => 'member', 'joined_at' => now(),
            'share_location' => true, 'last_latitude' => 41.0, 'last_longitude' => -4.0,
            'location_updated_at' => now(),
        ]);

        $near = User::factory()->create(['phone' => '+34600000002']);
        $group->members()->attach($near->id, [
            'role' => 'member', 'joined_at' => now(),
            'share_location' => true, 'last_latitude' => 40.4169, 'last_longitude' => -3.7039,
            'location_updated_at' => now(),
        ]);

        $response = $this->actingAs($caller)->postJson("/api/groups/{$group->id}/sos", [
            'latitude' => 40.4168,
            'longitude' => -3.7038,
        ]);

        $response->assertOk()
            ->assertJsonPath('name', $near->name)
            ->assertJsonPath('phone', '+34600000002');
    }

    public function test_sos_ignores_members_without_a_phone_number(): void
    {
        [$caller, $group] = $this->makeGroupWithMembers();

        $noPhone = User::factory()->create(['phone' => null]);
        $group->members()->attach($noPhone->id, [
            'role' => 'member', 'joined_at' => now(),
            'share_location' => true, 'last_latitude' => 40.4169, 'last_longitude' => -3.7039,
            'location_updated_at' => now(),
        ]);

        $withPhone = User::factory()->create(['phone' => '+34600000003']);
        $group->members()->attach($withPhone->id, [
            'role' => 'member', 'joined_at' => now(),
            'share_location' => true, 'last_latitude' => 41.5, 'last_longitude' => -4.5,
            'location_updated_at' => now(),
        ]);

        $response = $this->actingAs($caller)->postJson("/api/groups/{$group->id}/sos", [
            'latitude' => 40.4168,
            'longitude' => -3.7038,
        ]);

        $response->assertOk()->assertJsonPath('phone', '+34600000003');
    }

    public function test_sos_fails_clearly_when_no_one_qualifies(): void
    {
        [$caller, $group] = $this->makeGroupWithMembers();

        $this->actingAs($caller)
            ->postJson("/api/groups/{$group->id}/sos", ['latitude' => 40.4168, 'longitude' => -3.7038])
            ->assertUnprocessable();
    }

    public function test_sos_falls_back_to_the_callers_last_shared_location_when_no_fresh_fix_is_sent(): void
    {
        [$caller, $group] = $this->makeGroupWithMembers();
        $group->memberships()->where('user_id', $caller->id)->update([
            'share_location' => true, 'last_latitude' => 40.4168, 'last_longitude' => -3.7038,
            'location_updated_at' => now(),
        ]);

        $near = User::factory()->create(['phone' => '+34600000005']);
        $group->members()->attach($near->id, [
            'role' => 'member', 'joined_at' => now(),
            'share_location' => true, 'last_latitude' => 40.4169, 'last_longitude' => -3.7039,
            'location_updated_at' => now(),
        ]);

        // No latitude/longitude in the body at all — simulates the device
        // never getting a fresh GPS fix in time.
        $this->actingAs($caller)
            ->postJson("/api/groups/{$group->id}/sos", [])
            ->assertOk()
            ->assertJsonPath('phone', '+34600000005');
    }

    public function test_sos_fails_clearly_when_no_fix_is_sent_and_the_caller_has_no_last_location_either(): void
    {
        [$caller, $group] = $this->makeGroupWithMembers();

        $near = User::factory()->create(['phone' => '+34600000006']);
        $group->members()->attach($near->id, [
            'role' => 'member', 'joined_at' => now(),
            'share_location' => true, 'last_latitude' => 40.4169, 'last_longitude' => -3.7039,
            'location_updated_at' => now(),
        ]);

        $this->actingAs($caller)
            ->postJson("/api/groups/{$group->id}/sos", [])
            ->assertUnprocessable();
    }

    public function test_sos_notifies_the_rest_of_the_group(): void
    {
        [$caller, $group] = $this->makeGroupWithMembers();

        $bystander = User::factory()->create();
        $group->members()->attach($bystander->id, ['role' => 'member', 'joined_at' => now()]);

        $responder = User::factory()->create(['phone' => '+34600000004']);
        $group->members()->attach($responder->id, [
            'role' => 'member', 'joined_at' => now(),
            'share_location' => true, 'last_latitude' => 40.4169, 'last_longitude' => -3.7039,
            'location_updated_at' => now(),
        ]);

        $this->actingAs($caller)
            ->postJson("/api/groups/{$group->id}/sos", ['latitude' => 40.4168, 'longitude' => -3.7038])
            ->assertOk();

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $bystander->id,
            'type' => 'sos.triggered',
        ]);

        $this->assertDatabaseMissing('app_notifications', [
            'user_id' => $caller->id,
            'type' => 'sos.triggered',
        ]);
    }
}
