<?php

namespace Tests\Feature\Social;

use App\Models\Group;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlockTest extends TestCase
{
    use RefreshDatabase;

    private function groupWithTwoMembers(): array
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $group = Group::factory()->for($a, 'creator')->create();
        $group->members()->attach($a->id, ['role' => 'admin', 'joined_at' => now()]);
        $group->members()->attach($b->id, ['role' => 'member', 'joined_at' => now()]);

        return [$group, $a, $b];
    }

    public function test_a_user_can_block_and_unblock_another(): void
    {
        [, $a, $b] = $this->groupWithTwoMembers();

        $this->actingAs($a)->postJson("/api/users/{$b->id}/block")->assertOk();
        $this->assertDatabaseHas('user_blocks', ['blocker_id' => $a->id, 'blocked_id' => $b->id]);

        $this->actingAs($a)->getJson('/api/blocks')->assertOk()->assertJsonCount(1);

        $this->actingAs($a)->deleteJson("/api/users/{$b->id}/block")->assertOk();
        $this->assertDatabaseMissing('user_blocks', ['blocker_id' => $a->id, 'blocked_id' => $b->id]);
    }

    public function test_a_user_cannot_block_themselves(): void
    {
        [, $a] = $this->groupWithTwoMembers();

        $this->actingAs($a)->postJson("/api/users/{$a->id}/block")->assertUnprocessable();
    }

    public function test_blocking_hides_posts_both_ways(): void
    {
        [$group, $a, $b] = $this->groupWithTwoMembers();

        $postByB = Post::factory()->for($group)->for($b, 'author')->create();
        $postByA = Post::factory()->for($group)->for($a, 'author')->create();

        // Before blocking, both see each other's posts.
        $before = $this->actingAs($a)->getJson("/api/groups/{$group->id}/posts")->json('data');
        $this->assertCount(2, $before);

        $this->actingAs($a)->postJson("/api/users/{$b->id}/block")->assertOk();

        // A blocked B: A no longer sees B's post...
        $afterForA = $this->actingAs($a)->getJson("/api/groups/{$group->id}/posts")->json('data');
        $this->assertCount(1, $afterForA);
        $this->assertSame($postByA->id, $afterForA[0]['id']);

        // ...and B no longer sees A's post either (the hide is mutual regardless of who blocked whom).
        $afterForB = $this->actingAs($b)->getJson("/api/groups/{$group->id}/posts")->json('data');
        $this->assertCount(1, $afterForB);
        $this->assertSame($postByB->id, $afterForB[0]['id']);
    }
}
