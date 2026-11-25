<?php

namespace Tests\Feature\Post;

use App\Models\Group;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostAuthorizationTest extends TestCase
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

    public function test_feed_posts_and_comments_show_the_authors_group_nickname(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();
        $group->memberships()->where('user_id', $member->id)->update(['nickname' => 'Motete']);

        $post = Post::factory()->for($group)->for($member, 'author')->create();
        $this->actingAs($member)->postJson("/api/posts/{$post->id}/comments", ['body' => 'Hola']);

        $this->actingAs($admin)
            ->getJson("/api/groups/{$group->id}/posts")
            ->assertOk()
            ->assertJsonPath('data.0.author.nickname', 'Motete')
            ->assertJsonPath('data.0.comments.0.author.nickname', 'Motete');
    }

    public function test_a_stranger_cannot_view_the_feed(): void
    {
        [$group] = $this->makeGroupWithAdminAndMember();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->getJson("/api/groups/{$group->id}/posts")
            ->assertForbidden();
    }

    public function test_a_member_can_publish_a_post_and_see_it_in_the_feed(): void
    {
        [$group, , $member] = $this->makeGroupWithAdminAndMember();

        $this->actingAs($member)
            ->postJson("/api/groups/{$group->id}/posts", ['body' => 'Hola grupo'])
            ->assertCreated()
            ->assertJsonPath('body', 'Hola grupo');

        $this->actingAs($member)
            ->getJson("/api/groups/{$group->id}/posts")
            ->assertOk()
            ->assertJsonPath('total', 1);
    }

    public function test_a_post_requires_body_or_image(): void
    {
        [$group, , $member] = $this->makeGroupWithAdminAndMember();

        $this->actingAs($member)
            ->postJson("/api/groups/{$group->id}/posts", [])
            ->assertStatus(422);
    }

    public function test_a_member_can_like_and_unlike_a_post_once(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();
        $post = Post::factory()->for($group)->for($admin, 'author')->create();

        $this->actingAs($member)
            ->postJson("/api/posts/{$post->id}/like")
            ->assertCreated()
            ->assertJsonPath('likes_count', 1);

        // liking again is idempotent, not a duplicate row
        $this->actingAs($member)
            ->postJson("/api/posts/{$post->id}/like")
            ->assertCreated()
            ->assertJsonPath('likes_count', 1);

        $this->actingAs($member)
            ->deleteJson("/api/posts/{$post->id}/like")
            ->assertOk()
            ->assertJsonPath('likes_count', 0);
    }

    public function test_only_the_author_or_an_admin_can_delete_a_post(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();
        $otherMember = User::factory()->create();
        $group->members()->attach($otherMember->id, ['role' => 'member', 'joined_at' => now()]);
        $post = Post::factory()->for($group)->for($member, 'author')->create();

        $this->actingAs($otherMember)
            ->deleteJson("/api/posts/{$post->id}")
            ->assertForbidden();

        $this->actingAs($admin)
            ->deleteJson("/api/posts/{$post->id}")
            ->assertOk();
    }

    public function test_a_stranger_cannot_comment_on_a_post(): void
    {
        [$group, $admin] = $this->makeGroupWithAdminAndMember();
        $stranger = User::factory()->create();
        $post = Post::factory()->for($group)->for($admin, 'author')->create();

        $this->actingAs($stranger)
            ->postJson("/api/posts/{$post->id}/comments", ['body' => 'Colándome'])
            ->assertForbidden();
    }
}
