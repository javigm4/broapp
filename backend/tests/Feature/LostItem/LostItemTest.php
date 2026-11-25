<?php

namespace Tests\Feature\LostItem;

use App\Models\Group;
use App\Models\LostItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LostItemTest extends TestCase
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

    public function test_any_member_can_report_a_lost_item(): void
    {
        [$group, , $member] = $this->groupWithAdminAndMember();

        $response = $this->actingAs($member)->postJson("/api/groups/{$group->id}/lost-items", [
            'title' => 'Llaves de casa',
        ]);

        $response->assertCreated()->assertJsonPath('title', 'Llaves de casa')->assertJsonPath('status', 'perdido');
    }

    public function test_reporting_a_lost_item_notifies_other_members(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();

        $this->actingAs($member)->postJson("/api/groups/{$group->id}/lost-items", ['title' => 'Cartera']);

        $this->assertDatabaseHas('app_notifications', ['user_id' => $admin->id, 'type' => 'lost_item.reported']);
        $this->assertDatabaseMissing('app_notifications', ['user_id' => $member->id, 'type' => 'lost_item.reported']);
    }

    public function test_any_member_can_mark_an_item_recovered(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $item = LostItem::factory()->for($group)->for($admin, 'reporter')->create();

        $response = $this->actingAs($member)->postJson("/api/lost-items/{$item->id}/recover");

        $response->assertOk()->assertJsonPath('status', 'recuperado')->assertJsonPath('recoverer.id', $member->id);
    }

    public function test_a_stranger_cannot_report_or_view_lost_items(): void
    {
        [$group] = $this->groupWithAdminAndMember();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->getJson("/api/groups/{$group->id}/lost-items")->assertForbidden();
        $this->actingAs($stranger)->postJson("/api/groups/{$group->id}/lost-items", ['title' => 'Colarme'])->assertForbidden();
    }
}
