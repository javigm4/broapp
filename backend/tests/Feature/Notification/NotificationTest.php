<?php

namespace Tests\Feature\Notification;

use App\Models\Group;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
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

    public function test_publishing_a_post_notifies_other_group_members_but_not_the_author(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();

        $this->actingAs($admin)
            ->postJson("/api/groups/{$group->id}/posts", ['body' => 'Hola a todos'])
            ->assertCreated();

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $member->id,
            'type' => 'post.created',
        ]);
        $this->assertDatabaseMissing('app_notifications', [
            'user_id' => $admin->id,
            'type' => 'post.created',
        ]);
    }

    public function test_notifications_carry_who_triggered_them_including_their_group_nickname(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();
        $group->memberships()->where('user_id', $admin->id)->update(['nickname' => 'Jefe']);

        $this->actingAs($admin)
            ->postJson("/api/groups/{$group->id}/posts", ['body' => 'Hola a todos'])
            ->assertCreated();

        $notification = Notification::where('user_id', $member->id)->where('type', 'post.created')->firstOrFail();

        $this->assertSame($admin->id, $notification->payload['actor_id']);
        $this->assertSame($admin->name, $notification->payload['actor_name']);
        $this->assertSame('Jefe', $notification->payload['actor_nickname']);
    }

    public function test_a_user_can_only_mark_their_own_notification_as_read(): void
    {
        [, $admin, $member] = $this->makeGroupWithAdminAndMember();
        $notification = Notification::create(['user_id' => $member->id, 'type' => 'post.created', 'payload' => []]);

        $this->actingAs($admin)
            ->postJson("/api/notifications/{$notification->id}/read")
            ->assertForbidden();

        $this->actingAs($member)
            ->postJson("/api/notifications/{$notification->id}/read")
            ->assertOk()
            ->assertJsonPath('read_at', fn ($value) => $value !== null);
    }

    public function test_disabling_a_notification_preference_stops_new_notifications_of_that_type(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();

        $this->actingAs($member)
            ->putJson('/api/notification-preferences/post.created', ['enabled' => false])
            ->assertOk();

        $this->actingAs($admin)
            ->postJson("/api/groups/{$group->id}/posts", ['body' => 'Otro post'])
            ->assertCreated();

        $this->assertDatabaseMissing('app_notifications', [
            'user_id' => $member->id,
            'type' => 'post.created',
        ]);
    }

    public function test_liking_a_post_only_notifies_its_author(): void
    {
        [$group, $admin, $member] = $this->makeGroupWithAdminAndMember();
        $outsiderMember = User::factory()->create();
        $group->members()->attach($outsiderMember->id, ['role' => 'member', 'joined_at' => now()]);

        $post = \App\Models\Post::factory()->for($group)->for($admin, 'author')->create();

        $this->actingAs($member)
            ->postJson("/api/posts/{$post->id}/like")
            ->assertCreated();

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $admin->id,
            'type' => 'post.liked',
        ]);
        $this->assertDatabaseMissing('app_notifications', [
            'user_id' => $outsiderMember->id,
            'type' => 'post.liked',
        ]);
    }
}
