<?php

namespace Tests\Feature\Social;

use App\Models\Group;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function groupWithAdminAndMember(): array
    {
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $group = Group::factory()->for($admin, 'creator')->create();
        $group->members()->attach($admin->id, ['role' => 'admin', 'joined_at' => now()]);
        $group->members()->attach($member->id, ['role' => 'member', 'joined_at' => now()]);

        return [$group, $admin, $member];
    }

    public function test_a_member_can_report_a_post_and_admins_get_notified(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $post = Post::factory()->for($group)->for($admin, 'author')->create();

        $this->actingAs($member)->postJson('/api/reports', [
            'group_id' => $group->id,
            'reportable_type' => 'post',
            'reportable_id' => $post->id,
            'reason' => 'Contenido inapropiado.',
        ])->assertCreated();

        $this->assertDatabaseHas('reports', [
            'group_id' => $group->id,
            'reporter_id' => $member->id,
            'reported_user_id' => $admin->id,
            'reportable_type' => 'post',
            'reportable_id' => $post->id,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('app_notifications', ['user_id' => $admin->id, 'type' => 'report.created']);
    }

    public function test_reporting_a_post_from_a_different_group_is_rejected(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $otherGroup = Group::factory()->for($admin, 'creator')->create();
        $foreignPost = Post::factory()->for($otherGroup)->for($admin, 'author')->create();

        $this->actingAs($member)->postJson('/api/reports', [
            'group_id' => $group->id,
            'reportable_type' => 'post',
            'reportable_id' => $foreignPost->id,
            'reason' => 'x',
        ])->assertUnprocessable();
    }

    public function test_only_an_admin_can_list_or_review_reports(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $post = Post::factory()->for($group)->for($admin, 'author')->create();

        $this->actingAs($member)->postJson('/api/reports', [
            'group_id' => $group->id,
            'reportable_type' => 'post',
            'reportable_id' => $post->id,
            'reason' => 'x',
        ])->assertCreated();

        $this->actingAs($member)->getJson("/api/groups/{$group->id}/reports")->assertForbidden();

        $reports = $this->actingAs($admin)->getJson("/api/groups/{$group->id}/reports")->assertOk()->json();
        $this->assertCount(1, $reports);

        $this->actingAs($member)->postJson("/api/reports/{$reports[0]['id']}/review")->assertForbidden();
        $this->actingAs($admin)->postJson("/api/reports/{$reports[0]['id']}/review")->assertOk();
        $this->assertDatabaseHas('reports', ['id' => $reports[0]['id'], 'status' => 'reviewed']);
    }

    public function test_reporting_a_post_hides_it_immediately_until_an_admin_restores_it(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $post = Post::factory()->for($group)->for($admin, 'author')->create();

        // Visible to the member before any report.
        $this->assertCount(1, $this->actingAs($member)->getJson("/api/groups/{$group->id}/posts")->json('data'));

        $this->actingAs($member)->postJson('/api/reports', [
            'group_id' => $group->id,
            'reportable_type' => 'post',
            'reportable_id' => $post->id,
            'reason' => 'x',
        ])->assertCreated();

        $this->assertDatabaseHas('posts', ['id' => $post->id]);
        $this->assertNotNull($post->fresh()->hidden_at);

        // Gone from an ordinary member's feed...
        $this->assertCount(0, $this->actingAs($member)->getJson("/api/groups/{$group->id}/posts")->json('data'));
        // ...but an admin still sees it, so they have something to review.
        $this->assertCount(1, $this->actingAs($admin)->getJson("/api/groups/{$group->id}/posts")->json('data'));

        $report = \App\Models\Report::where('reportable_id', $post->id)->first();
        $this->actingAs($admin)->postJson("/api/reports/{$report->id}/review")->assertOk();

        $this->assertNull($post->fresh()->hidden_at);
        $this->assertCount(1, $this->actingAs($member)->getJson("/api/groups/{$group->id}/posts")->json('data'));
    }

    public function test_deleting_reported_content_marks_its_reports_reviewed(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $post = Post::factory()->for($group)->for($admin, 'author')->create();

        $this->actingAs($member)->postJson('/api/reports', [
            'group_id' => $group->id,
            'reportable_type' => 'post',
            'reportable_id' => $post->id,
            'reason' => 'x',
        ])->assertCreated();

        $this->actingAs($admin)->deleteJson("/api/posts/{$post->id}")->assertOk();

        $report = \App\Models\Report::where('reportable_id', $post->id)->first();
        $this->assertSame('reviewed', $report->status);
    }
}
