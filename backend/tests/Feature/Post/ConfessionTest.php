<?php

namespace Tests\Feature\Post;

use App\Events\PostPublished;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ConfessionTest extends TestCase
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

    public function test_an_anonymous_post_hides_its_author_from_the_api(): void
    {
        [$group, , $member] = $this->makeGroupWithAdminAndMember();

        $response = $this->actingAs($member)
            ->postJson("/api/groups/{$group->id}/posts", [
                'body' => 'Confieso que me comí la pizza de todos',
                'is_anonymous' => true,
            ])
            ->assertCreated();

        $this->assertNull($response->json('author'));
        $this->assertNull($response->json('user_id'));

        // still stored for internal moderation
        $this->assertDatabaseHas('posts', ['user_id' => $member->id, 'is_anonymous' => true]);
    }

    public function test_only_an_admin_can_reveal_a_confessions_author(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();
        $otherMember = User::factory()->create();
        $group->members()->attach($otherMember->id, ['role' => 'member', 'joined_at' => now()]);

        $post = \App\Models\Post::factory()->for($group)->for($member, 'author')->create(['is_anonymous' => true]);

        $this->actingAs($otherMember)
            ->postJson("/api/posts/{$post->id}/reveal-author")
            ->assertForbidden();

        $this->actingAs($admin)
            ->postJson("/api/posts/{$post->id}/reveal-author")
            ->assertOk()
            ->assertJsonPath('id', $member->id);

        $this->assertDatabaseHas('confession_access_logs', ['post_id' => $post->id, 'viewed_by' => $admin->id]);
    }

    public function test_the_realtime_broadcast_also_hides_an_anonymous_authors_identity(): void
    {
        [$group, , $member] = $this->makeGroupWithAdminAndMember();
        Event::fake([PostPublished::class]);

        $this->actingAs($member)
            ->postJson("/api/groups/{$group->id}/posts", [
                'body' => 'Confesión secreta',
                'is_anonymous' => true,
            ])
            ->assertCreated();

        Event::assertDispatched(PostPublished::class, function (PostPublished $event) {
            $payload = $event->broadcastWith()['post'];

            return $payload['user_id'] === null && $payload['author'] === null;
        });
    }
}
