<?php

namespace Tests\Feature\Engagement;

use App\Models\Group;
use App\Models\User;
use App\Services\EngagementReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EngagementReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_streak_reminder_only_fires_for_a_streak_about_to_break(): void
    {
        $atRisk = User::factory()->create(['login_streak' => 5, 'last_streak_claim_at' => now()->subDay()]);
        $safeToday = User::factory()->create(['login_streak' => 3, 'last_streak_claim_at' => now()]);
        $alreadyBroken = User::factory()->create(['login_streak' => 2, 'last_streak_claim_at' => now()->subDays(4)]);
        $noStreak = User::factory()->create(['login_streak' => 0, 'last_streak_claim_at' => null]);

        $count = app(EngagementReminderService::class)->sendStreakReminders();

        $this->assertSame(1, $count);
        $this->assertDatabaseHas('app_notifications', ['user_id' => $atRisk->id, 'type' => 'streak.at_risk']);
        $this->assertDatabaseMissing('app_notifications', ['user_id' => $safeToday->id, 'type' => 'streak.at_risk']);
        $this->assertDatabaseMissing('app_notifications', ['user_id' => $alreadyBroken->id, 'type' => 'streak.at_risk']);
        $this->assertDatabaseMissing('app_notifications', ['user_id' => $noStreak->id, 'type' => 'streak.at_risk']);
    }

    public function test_free_pack_reminder_only_fires_when_todays_pack_is_unclaimed(): void
    {
        $neverClaimed = User::factory()->create();
        $groupA = Group::factory()->for($neverClaimed, 'creator')->create();
        $groupA->members()->attach($neverClaimed->id, ['role' => 'admin', 'joined_at' => now()]);

        $claimedToday = User::factory()->create();
        $groupB = Group::factory()->for($claimedToday, 'creator')->create();
        $groupB->members()->attach($claimedToday->id, ['role' => 'admin', 'joined_at' => now(), 'free_pack_claimed_at' => now()]);

        $claimedYesterday = User::factory()->create();
        $groupC = Group::factory()->for($claimedYesterday, 'creator')->create();
        $groupC->members()->attach($claimedYesterday->id, ['role' => 'admin', 'joined_at' => now(), 'free_pack_claimed_at' => now()->subDay()]);

        $count = app(EngagementReminderService::class)->sendFreePackReminders();

        $this->assertSame(2, $count);
        $this->assertDatabaseHas('app_notifications', ['user_id' => $neverClaimed->id, 'type' => 'album.free_pack_ready']);
        $this->assertDatabaseMissing('app_notifications', ['user_id' => $claimedToday->id, 'type' => 'album.free_pack_ready']);
        $this->assertDatabaseHas('app_notifications', ['user_id' => $claimedYesterday->id, 'type' => 'album.free_pack_ready']);
    }

    public function test_inactivity_reminder_only_fires_in_the_two_to_three_day_window(): void
    {
        $justRight = User::factory()->create();
        $group = Group::factory()->for($justRight, 'creator')->create();
        $group->members()->attach($justRight->id, ['role' => 'admin', 'joined_at' => now()]);
        $justRight->createToken('test')->accessToken->forceFill(['last_used_at' => now()->subDays(2)->subHour()])->save();

        $stillActive = User::factory()->create();
        $groupD = Group::factory()->for($stillActive, 'creator')->create();
        $groupD->members()->attach($stillActive->id, ['role' => 'admin', 'joined_at' => now()]);
        $stillActive->createToken('test')->accessToken->forceFill(['last_used_at' => now()])->save();

        $longGone = User::factory()->create();
        $groupE = Group::factory()->for($longGone, 'creator')->create();
        $groupE->members()->attach($longGone->id, ['role' => 'admin', 'joined_at' => now()]);
        $longGone->createToken('test')->accessToken->forceFill(['last_used_at' => now()->subDays(10)])->save();

        $noGroups = User::factory()->create();
        $noGroups->createToken('test')->accessToken->forceFill(['last_used_at' => now()->subDays(2)->subHour()])->save();

        $count = app(EngagementReminderService::class)->sendInactivityReminders();

        $this->assertSame(1, $count);
        $this->assertDatabaseHas('app_notifications', ['user_id' => $justRight->id, 'type' => 'engagement.inactive']);
        $this->assertDatabaseMissing('app_notifications', ['user_id' => $stillActive->id, 'type' => 'engagement.inactive']);
        $this->assertDatabaseMissing('app_notifications', ['user_id' => $longGone->id, 'type' => 'engagement.inactive']);
        $this->assertDatabaseMissing('app_notifications', ['user_id' => $noGroups->id, 'type' => 'engagement.inactive']);
    }
}
