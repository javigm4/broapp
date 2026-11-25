<?php

namespace Tests\Feature\Challenge;

use App\Models\Challenge;
use App\Models\Group;
use App\Models\User;
use App\Services\DailyChallengeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyChallengeTest extends TestCase
{
    use RefreshDatabase;

    private function groupWithMember(): array
    {
        $admin = User::factory()->create();
        $group = Group::factory()->for($admin, 'creator')->create(['super_admin_id' => $admin->id]);
        $group->members()->attach($admin->id, ['role' => 'admin', 'joined_at' => now()]);

        return [$group, $admin];
    }

    public function test_it_creates_one_group_wide_daily_challenge(): void
    {
        [$group] = $this->groupWithMember();

        $created = app(DailyChallengeGenerator::class)->generateFor($group);

        $this->assertTrue($created);
        $this->assertDatabaseCount('challenges', 1);
        $this->assertDatabaseHas('challenges', [
            'group_id' => $group->id,
            'source' => 'daily',
            'target_user_id' => null,
        ]);
    }

    public function test_it_skips_a_group_that_already_has_one_today(): void
    {
        [$group] = $this->groupWithMember();
        $generator = app(DailyChallengeGenerator::class);

        $this->assertTrue($generator->generateFor($group));
        $this->assertFalse($generator->generateFor($group));
        $this->assertDatabaseCount('challenges', 1);
    }

    public function test_it_skips_a_group_with_no_members(): void
    {
        $group = Group::factory()->create();

        $this->assertFalse(app(DailyChallengeGenerator::class)->generateFor($group));
        $this->assertDatabaseCount('challenges', 0);
    }

    public function test_it_posts_the_daily_challenge_to_the_feed(): void
    {
        [$group, $admin] = $this->groupWithMember();

        app(DailyChallengeGenerator::class)->generateFor($group);
        $challenge = Challenge::where('group_id', $group->id)->first();

        $this->assertDatabaseHas('posts', ['group_id' => $group->id, 'user_id' => $admin->id]);
        $this->actingAs($admin)
            ->getJson("/api/groups/{$group->id}/posts")
            ->assertOk()
            ->assertJsonFragment(['body' => "📅 Reto del día: {$challenge->title}"]);
    }

    public function test_it_does_not_repeat_yesterdays_pick(): void
    {
        [$group, $admin] = $this->groupWithMember();

        $yesterday = Challenge::factory()->for($group)->for($admin, 'creator')->create([
            'source' => 'daily',
            'title' => 'Manda un meme al grupo',
        ]);
        $yesterday->forceFill(['created_at' => now()->subDay()])->save();

        app(DailyChallengeGenerator::class)->generateFor($group);

        $today = Challenge::where('group_id', $group->id)->where('id', '!=', $yesterday->id)->first();
        $this->assertNotNull($today);
        $this->assertNotSame('Manda un meme al grupo', $today->title);
    }
}
