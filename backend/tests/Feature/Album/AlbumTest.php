<?php

namespace Tests\Feature\Album;

use App\Models\AlbumCromo;
use App\Models\AlbumPhoto;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AlbumTest extends TestCase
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

    private function giveKarma(Group $group, User $user, int $amount): void
    {
        $group->memberships()->where('user_id', $user->id)->first()->update(['karma_points' => $amount]);
    }

    /**
     * uploadPhoto() only accepts URLs that actually exist on our own storage (closes the
     * "inject any external image" hole) — so tests that exercise it need a real upload first,
     * not a bare made-up URL string.
     */
    private function uploadRealPhoto(User $user): string
    {
        // Storage::fake() alone doesn't carry over the 'public' disk's configured URL base, so
        // url() on the faked disk would return a bare path instead of an absolute URL. Re-use
        // the REAL configured base (not a hardcoded guess) so it also matches what
        // AlbumController::isOwnUpload() checks against via the same config key.
        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);

        return $this->actingAs($user)
            ->postJson('/api/media', ['image' => UploadedFile::fake()->image('photo.jpg')])
            ->assertCreated()
            ->json('url');
    }

    public function test_any_member_can_upload_a_photo_and_others_are_notified(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $url = $this->uploadRealPhoto($member);

        $this->actingAs($member)
            ->postJson("/api/groups/{$group->id}/album/photos", ['image_url' => $url])
            ->assertCreated();

        $this->assertDatabaseHas('app_notifications', ['user_id' => $admin->id, 'type' => 'album.photo_added']);
    }

    public function test_opening_a_pack_requires_enough_karma(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        AlbumPhoto::factory()->for($group)->for($admin, 'uploader')->create();
        $this->giveKarma($group, $member, 4);

        $this->actingAs($member)
            ->postJson("/api/groups/{$group->id}/album/packs")
            ->assertUnprocessable();
    }

    public function test_opening_a_pack_with_an_empty_pool_seeds_starter_photos_that_actually_persist(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $this->giveKarma($group, $member, 1000);

        $response = $this->actingAs($member)
            ->postJson("/api/groups/{$group->id}/album/packs")
            ->assertOk();

        $cards = $response->json('cards');
        $this->assertNotEmpty($cards);
        $this->assertStringContainsString('http', $cards[0]['image_url']);
        $this->assertNotSame(0, $cards[0]['id'], 'the pulled card must be a real, persisted AlbumPhoto, not a throwaway one');

        // Seeded once, as real rows — not regenerated on every pack.
        $this->assertSame(7, AlbumPhoto::where('group_id', $group->id)->count());
        $this->assertDatabaseHas('album_cromos', [
            'group_id' => $group->id,
            'user_id' => $member->id,
            'album_photo_id' => $cards[0]['id'],
        ]);
    }

    public function test_repeated_packs_from_a_small_pool_eventually_produce_a_duplicate(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $this->giveKarma($group, $member, 1000);

        // Pool seeds at 7 starter photos, 1 card/pack — 8 pulls can't all be unique.
        for ($i = 0; $i < 8; $i++) {
            $this->actingAs($member)->postJson("/api/groups/{$group->id}/album/packs")->assertOk();
        }

        $totalCopies = AlbumCromo::where('group_id', $group->id)->where('user_id', $member->id)->sum('count');
        $uniqueOwned = AlbumCromo::where('group_id', $group->id)->where('user_id', $member->id)->where('count', '>', 0)->count();

        $this->assertSame(8, $totalCopies);
        $this->assertLessThan($totalCopies, $uniqueOwned);
    }

    public function test_pack_size_scales_with_pool_size_per_spec_examples(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        AlbumPhoto::factory()->for($group)->for($admin, 'uploader')->count(20)->create();
        $this->giveKarma($group, $member, 20);

        $response = $this->actingAs($member)->postJson("/api/groups/{$group->id}/album/packs")->assertOk();

        $this->assertCount(2, $response->json('cards'));
        $this->assertSame(0, $response->json('karma_points'));
    }

    public function test_pack_size_is_capped_at_seven(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        AlbumPhoto::factory()->for($group)->for($admin, 'uploader')->count(100)->create();
        $this->giveKarma($group, $member, 20);

        $response = $this->actingAs($member)->postJson("/api/groups/{$group->id}/album/packs")->assertOk();

        $this->assertCount(7, $response->json('cards'));
    }

    public function test_pack_opening_auto_registers_cards_and_creates_duplicates(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $photo = AlbumPhoto::factory()->for($group)->for($admin, 'uploader')->create();
        $this->giveKarma($group, $member, 40);

        $this->actingAs($member)->postJson("/api/groups/{$group->id}/album/packs")->assertOk();
        $this->assertDatabaseHas('album_cromos', ['group_id' => $group->id, 'user_id' => $member->id, 'album_photo_id' => $photo->id]);

        $this->actingAs($member)->postJson("/api/groups/{$group->id}/album/packs")->assertOk();
        $this->assertDatabaseHas('album_cromos', ['group_id' => $group->id, 'user_id' => $member->id, 'album_photo_id' => $photo->id, 'count' => 2]);
    }

    public function test_completing_the_album_notifies_the_group_once(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        // A tiny pool so one pack is (almost) guaranteed to complete it.
        $photos = AlbumPhoto::factory()->for($group)->for($admin, 'uploader')->count(1)->create();
        $this->giveKarma($group, $member, 20);

        $response = $this->actingAs($member)->postJson("/api/groups/{$group->id}/album/packs")->assertOk();

        $this->assertTrue($response->json('album_completed'));
        $this->assertDatabaseHas('app_notifications', ['user_id' => $admin->id, 'type' => 'album.completed']);
        $this->assertDatabaseCount('app_notifications', 2); // photo_added recipient tally not counted here — just completed + pack_opened
    }

    public function test_a_member_can_only_offer_a_cromo_they_have_duplicated(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $photoA = AlbumPhoto::factory()->for($group)->for($admin, 'uploader')->create();
        $photoB = AlbumPhoto::factory()->for($group)->for($admin, 'uploader')->create();

        AlbumCromo::create(['group_id' => $group->id, 'user_id' => $member->id, 'album_photo_id' => $photoA->id, 'count' => 1]);
        AlbumCromo::create(['group_id' => $group->id, 'user_id' => $admin->id, 'album_photo_id' => $photoB->id, 'count' => 2]);

        $this->actingAs($member)->postJson("/api/groups/{$group->id}/album/trades", [
            'to_user_id' => $admin->id,
            'offered_photo_id' => $photoA->id,
            'requested_photo_id' => $photoB->id,
        ])->assertUnprocessable();
    }

    public function test_a_full_trade_swaps_cromo_ownership_on_accept(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $photoA = AlbumPhoto::factory()->for($group)->for($admin, 'uploader')->create();
        $photoB = AlbumPhoto::factory()->for($group)->for($admin, 'uploader')->create();

        AlbumCromo::create(['group_id' => $group->id, 'user_id' => $member->id, 'album_photo_id' => $photoA->id, 'count' => 2]);
        AlbumCromo::create(['group_id' => $group->id, 'user_id' => $admin->id, 'album_photo_id' => $photoB->id, 'count' => 2]);

        $trade = $this->actingAs($member)->postJson("/api/groups/{$group->id}/album/trades", [
            'to_user_id' => $admin->id,
            'offered_photo_id' => $photoA->id,
            'requested_photo_id' => $photoB->id,
        ])->assertCreated()->json();

        // The proposer cannot accept their own trade.
        $this->actingAs($member)->postJson("/api/album-trades/{$trade['id']}/respond", ['accept' => true])->assertForbidden();

        $this->actingAs($admin)->postJson("/api/album-trades/{$trade['id']}/respond", ['accept' => true])
            ->assertOk()
            ->assertJsonPath('status', 'accepted');

        $this->assertDatabaseHas('album_cromos', ['user_id' => $member->id, 'album_photo_id' => $photoA->id, 'count' => 1]);
        $this->assertDatabaseHas('album_cromos', ['user_id' => $member->id, 'album_photo_id' => $photoB->id, 'count' => 1]);
        $this->assertDatabaseHas('album_cromos', ['user_id' => $admin->id, 'album_photo_id' => $photoB->id, 'count' => 1]);
        $this->assertDatabaseHas('album_cromos', ['user_id' => $admin->id, 'album_photo_id' => $photoA->id, 'count' => 1]);
    }

    public function test_only_the_proposer_can_cancel_a_pending_trade(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();
        $photoA = AlbumPhoto::factory()->for($group)->for($admin, 'uploader')->create();
        $photoB = AlbumPhoto::factory()->for($group)->for($admin, 'uploader')->create();
        AlbumCromo::create(['group_id' => $group->id, 'user_id' => $member->id, 'album_photo_id' => $photoA->id, 'count' => 2]);

        $trade = $this->actingAs($member)->postJson("/api/groups/{$group->id}/album/trades", [
            'to_user_id' => $admin->id,
            'offered_photo_id' => $photoA->id,
            'requested_photo_id' => $photoB->id,
        ])->json();

        $this->actingAs($admin)->postJson("/api/album-trades/{$trade['id']}/cancel")->assertForbidden();
        $this->actingAs($member)->postJson("/api/album-trades/{$trade['id']}/cancel")
            ->assertOk()
            ->assertJsonPath('status', 'cancelled');
    }

    /**
     * Regression test: with a big enough pool, pure random-with-replacement
     * could keep handing out duplicates of already-owned photos for many
     * packs before ever drawing one specific new upload. Packs must instead
     * guarantee unowned photos over duplicates whenever any are left.
     */
    public function test_a_freshly_uploaded_photo_is_drawn_before_any_duplicate(): void
    {
        [$group, $admin, $member] = $this->groupWithAdminAndMember();

        // A big pool the member already owns every card of.
        for ($i = 0; $i < 30; $i++) {
            $photo = AlbumPhoto::factory()->for($group)->for($admin, 'uploader')->create();
            AlbumCromo::create(['group_id' => $group->id, 'user_id' => $member->id, 'album_photo_id' => $photo->id, 'count' => 1]);
        }

        // Now someone adds one brand new photo nobody owns yet.
        $freshUrl = $this->uploadRealPhoto($admin);
        $freshPhoto = $this->actingAs($admin)
            ->postJson("/api/groups/{$group->id}/album/photos", ['image_url' => $freshUrl])
            ->json();

        $this->giveKarma($group, $member, 20);

        $response = $this->actingAs($member)
            ->postJson("/api/groups/{$group->id}/album/packs")
            ->assertOk();

        // Only one photo in the whole pool is unowned, so the very first
        // card of the pack must be it — once that single unowned photo is
        // drawn, the rest of the pack falls back to the full pool (that's
        // where real duplicates, needed for trading, are supposed to come
        // from), so later cards aren't constrained the same way.
        $cards = $response->json('cards');
        $this->assertSame($freshPhoto['id'], $cards[0]['id']);
        $this->assertTrue($cards[0]['is_new']);
    }
}
