<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AlbumCromo;
use App\Models\AlbumPhoto;
use App\Models\AlbumTrade;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use App\Services\EventLogger;
use App\Support\GroupNicknames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AlbumController extends Controller
{
    public function __construct(private EventLogger $events) {}

    public function photos(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        return response()->json($group->albumPhotos()->with('uploader:id,name,avatar_url')->latest()->get());
    }

    /** Every photo in the group's pool, annotated with how many the viewer owns (0 = not pulled yet). */
    public function collection(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $photos = $group->albumPhotos()->with('uploader:id,name,avatar_url')->get();
        $mine = AlbumCromo::where('group_id', $group->id)
            ->where('user_id', $request->user()->id)
            ->pluck('count', 'album_photo_id');

        return response()->json($photos->map(fn (AlbumPhoto $photo) => [
            ...$photo->toArray(),
            'count' => $mine->get($photo->id, 0),
        ]));
    }

    public function uploadPhoto(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $data = $request->validate(['image_url' => ['required', 'string', 'url', 'max:2048']]);

        if (! $this->isOwnUpload($data['image_url'])) {
            return response()->json(['message' => 'La imagen debe subirse primero desde la app.'], 422);
        }

        $photo = AlbumPhoto::create([
            'group_id' => $group->id,
            'uploaded_by' => $request->user()->id,
            'image_url' => $data['image_url'],
        ]);

        $this->events->log('album.photo_added', $request->user(), $group, ['album_photo_id' => $photo->id]);

        return response()->json($photo->load('uploader:id,name,avatar_url'), 201);
    }

    /**
     * Confirms this URL was actually produced by our own MediaController upload rather than being
     * an arbitrary external image — checks it matches one of our storage disks' URL prefix AND that
     * the file genuinely exists there. The only way to get such a URL is to have already uploaded
     * that exact file through our own size/type-checked pipeline, which also stops anyone from
     * bypassing MediaController's validation by handing uploadPhoto() a URL directly.
     */
    private function isOwnUpload(string $url): bool
    {
        foreach (['r2', 'public'] as $disk) {
            $base = rtrim((string) config("filesystems.disks.{$disk}.url"), '/');

            if ($base === '' || ! str_starts_with($url, $base.'/')) {
                continue;
            }

            $path = substr($url, strlen($base) + 1);

            if ($path !== '' && Storage::disk($disk)->exists($path)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Admin-only moderation: removes a photo from the group's pool entirely
     * (e.g. someone uploaded something the group doesn't want circulating).
     * Cascades to every member's owned copies and any pending trades for it.
     */
    public function deletePhoto(Request $request, Group $group, AlbumPhoto $photo): JsonResponse
    {
        $this->authorize('manageContent', $group);

        abort_if($photo->group_id !== $group->id, 404);

        $photo->delete();

        return response()->json(['message' => 'Foto eliminada del álbum.']);
    }

    /**
     * Spends karma for a random pull of cards() cards from the group's pool
     * (drawn with replacement, so a pack can itself contain a duplicate).
     * cards() scales with how many unique photos the group has unlocked —
     * 20 photos -> 2 cards, 70 -> 7, capped at 7 either way.
     */
    public function openPack(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $cost = (int) config('broapp.album_pack_karma_cost', 20);
        $userId = $request->user()->id;
        $user = $request->user();

        return DB::transaction(function () use ($group, $user, $userId, $cost) {
            // Row lock for the whole transaction — without it, two concurrent "open pack"
            // requests can both read the same stale balance and both pass the karma check.
            $membership = $group->memberships()->where('user_id', $userId)->lockForUpdate()->firstOrFail();

            if ($membership->karma_points < $cost) {
                return response()->json(['message' => "Necesitas {$cost} puntos de karma para abrir un sobre."], 422);
            }

            $membership->decrement('karma_points', $cost);
            $pulled = $this->drawPackCards($group, $user);

            $this->events->log('album.pack_opened', $user, $group, ['cards' => count($pulled)]);
            $justCompleted = $this->checkAlbumCompletion($group, $membership, $user);

            return response()->json($this->presentPackResult($pulled, $membership, $justCompleted));
        });
    }

    /**
     * One truly free pack per group per calendar day — no karma required,
     * so there's always a reason to open the app even with an empty
     * balance. The retention hook: come back tomorrow for the next one.
     */
    public function freePack(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $userId = $request->user()->id;
        $user = $request->user();

        return DB::transaction(function () use ($group, $user, $userId) {
            // Same race as openPack(), just over "already claimed today" instead of karma:
            // without the lock, two near-simultaneous requests could both pass the check
            // and both get a free pack.
            $membership = $group->memberships()->where('user_id', $userId)->lockForUpdate()->firstOrFail();

            if ($membership->free_pack_claimed_at?->isToday()) {
                return response()->json(['message' => 'Ya has abierto tu sobre gratis de hoy. Vuelve mañana.'], 422);
            }

            $membership->update(['free_pack_claimed_at' => now()]);
            $pulled = $this->drawPackCards($group, $user);

            $this->events->log('album.pack_opened', $user, $group, ['cards' => count($pulled), 'free' => true]);
            $justCompleted = $this->checkAlbumCompletion($group, $membership, $user);

            return response()->json($this->presentPackResult($pulled, $membership, $justCompleted));
        });
    }

    /**
     * Cards a newly-uploaded photo has to compete with grow every time
     * someone adds one, so pure random-with-replacement can bury it for a
     * long time behind duplicates of whatever's already in the pool. Bias
     * every draw toward photos this player doesn't own yet — once those
     * run out (they've unlocked the whole pool), it falls back to
     * full-pool random, which is where real duplicates (for trading) start
     * coming from. Shared by both the paid and the free daily pack — the
     * odds are identical, only whether karma changes hands differs.
     *
     * @return array<int, array{album_photo_id: int, is_new: bool}>
     */
    private function drawPackCards(Group $group, User $user): array
    {
        $this->ensureStarterPhotos($group, $user);

        $photoIds = $group->albumPhotos()->pluck('id');
        $cardsPerPack = min(7, intdiv($photoIds->count(), 10) ?: 1);

        $unownedIds = $photoIds->diff(
            AlbumCromo::where('group_id', $group->id)
                ->where('user_id', $user->id)
                ->where('count', '>', 0)
                ->pluck('album_photo_id')
        )->values();

        $pulled = [];
        for ($i = 0; $i < $cardsPerPack; $i++) {
            $drawingFromUnowned = $unownedIds->isNotEmpty();
            $photoId = $drawingFromUnowned ? $unownedIds->random() : $photoIds->random();

            if ($drawingFromUnowned) {
                $unownedIds = $unownedIds->reject(fn ($id) => $id === $photoId)->values();
            }

            $cromo = AlbumCromo::firstOrCreate(
                ['group_id' => $group->id, 'user_id' => $user->id, 'album_photo_id' => $photoId],
                ['count' => 0]
            );
            $isNew = $cromo->count === 0;
            $cromo->increment('count');

            $pulled[] = ['album_photo_id' => $photoId, 'is_new' => $isNew];
        }

        return $pulled;
    }

    private function checkAlbumCompletion(Group $group, GroupMember $membership, User $user): bool
    {
        $photoIds = $group->albumPhotos()->pluck('id');
        $ownedUnique = AlbumCromo::where('group_id', $group->id)
            ->where('user_id', $user->id)
            ->where('count', '>', 0)
            ->count();

        if ($ownedUnique >= $photoIds->count() && $membership->album_completed_at === null) {
            $membership->update(['album_completed_at' => now()]);
            $this->events->log('album.completed', $user, $group, []);

            return true;
        }

        return false;
    }

    /** @param array<int, array{album_photo_id: int, is_new: bool}> $pulled */
    private function presentPackResult(array $pulled, GroupMember $membership, bool $justCompleted): array
    {
        $photosById = AlbumPhoto::whereIn('id', collect($pulled)->pluck('album_photo_id')->unique())->get()->keyBy('id');

        return [
            'cards' => collect($pulled)->map(fn (array $pull) => [
                ...$photosById[$pull['album_photo_id']]->toArray(),
                'is_new' => $pull['is_new'],
            ])->values(),
            'karma_points' => $membership->fresh()->karma_points,
            'album_completed' => $justCompleted,
        ];
    }

    /**
     * The very first pack anyone opens in a group with an empty photo pool
     * seeds it with a handful of stock photos — as real, persisted
     * AlbumPhoto rows, not throwaway images — so packs actually build a
     * shared collection (duplicates included) from day one, before anyone's
     * uploaded a real photo. Once the group has its own photos this never
     * runs again.
     */
    private function ensureStarterPhotos(Group $group, User $user): void
    {
        if ($group->albumPhotos()->exists()) {
            return;
        }

        $starterImages = [
            'https://images.unsplash.com/photo-1517849845537-4d257902454a?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1525253086316-d0c936c814f8?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1493246507139-91e8fad9978e?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1517486800579-7a4d8f0cf6cb?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1470770841072-f978cf4d019e?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1504593811423-6dd665756598?auto=format&fit=crop&w=900&q=80',
        ];

        foreach ($starterImages as $imageUrl) {
            AlbumPhoto::create([
                'group_id' => $group->id,
                'uploaded_by' => $user->id,
                'image_url' => $imageUrl,
            ]);
        }
    }

    public function trades(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $nicknames = GroupNicknames::map($group);

        $trades = $group->albumTrades()
            ->where(fn ($q) => $q->where('from_user_id', $request->user()->id)->orWhere('to_user_id', $request->user()->id))
            ->with(['fromUser:id,name,avatar_url', 'toUser:id,name,avatar_url', 'offeredPhoto', 'requestedPhoto'])
            ->latest()
            ->get()
            ->each(function (AlbumTrade $trade) use ($nicknames) {
                GroupNicknames::attach($trade->fromUser, $nicknames);
                GroupNicknames::attach($trade->toUser, $nicknames);
            });

        return response()->json($trades);
    }

    public function proposeTrade(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $data = $request->validate([
            'to_user_id' => ['required', 'integer', 'exists:users,id'],
            'offered_photo_id' => ['required', 'integer', 'exists:album_photos,id'],
            'requested_photo_id' => ['required', 'integer', 'exists:album_photos,id'],
        ]);

        if ($data['to_user_id'] === $request->user()->id) {
            return response()->json(['message' => 'No puedes proponerte un intercambio a ti mismo.'], 422);
        }

        if (! $group->memberships()->where('user_id', $data['to_user_id'])->exists()) {
            return response()->json(['message' => 'Esa persona no es miembro del grupo.'], 422);
        }

        $myCount = AlbumCromo::where('group_id', $group->id)
            ->where('user_id', $request->user()->id)
            ->where('album_photo_id', $data['offered_photo_id'])
            ->value('count') ?? 0;

        // Every other pending trade already offering this same photo has a
        // claim on one of these copies too — without this, offering the
        // same single duplicate to several people at once (each proposal
        // checks the count independently, nothing's reserved yet) lets all
        // of them get accepted and gives away copies the player never
        // actually had spare, including the one they meant to keep.
        $pendingOffersOfThisPhoto = AlbumTrade::where('group_id', $group->id)
            ->where('from_user_id', $request->user()->id)
            ->where('offered_photo_id', $data['offered_photo_id'])
            ->where('status', 'pending')
            ->count();

        if ($myCount < $pendingOffersOfThisPhoto + 2) {
            return response()->json(['message' => 'Solo puedes ofrecer cromos que tengas repetidos (y ya tienes otro intercambio pendiente con este mismo cromo).'], 422);
        }

        $trade = AlbumTrade::create([
            'group_id' => $group->id,
            'from_user_id' => $request->user()->id,
            'to_user_id' => $data['to_user_id'],
            'offered_photo_id' => $data['offered_photo_id'],
            'requested_photo_id' => $data['requested_photo_id'],
            'status' => 'pending',
        ]);

        $this->events->log('album.trade_proposed', $request->user(), $group, [
            'trade_id' => $trade->id,
            'other_user_id' => $data['to_user_id'],
        ]);

        $trade->load(['fromUser:id,name,avatar_url', 'toUser:id,name,avatar_url', 'offeredPhoto', 'requestedPhoto']);
        $nicknames = GroupNicknames::map($group);
        GroupNicknames::attach($trade->fromUser, $nicknames);
        GroupNicknames::attach($trade->toUser, $nicknames);

        return response()->json($trade, 201);
    }

    public function respondTrade(Request $request, AlbumTrade $trade): JsonResponse
    {
        $this->authorize('view', $trade->group);

        if ($trade->to_user_id !== $request->user()->id) {
            return response()->json(['message' => 'Solo el destinatario puede responder a este intercambio.'], 403);
        }

        $data = $request->validate(['accept' => ['required', 'boolean']]);

        if (! $data['accept']) {
            $updated = AlbumTrade::whereKey($trade->id)->where('status', 'pending')->update(['status' => 'declined']);
            abort_unless($updated, 422, 'Este intercambio ya no está pendiente.');

            $this->events->log('album.trade_declined', $request->user(), $trade->group, [
                'trade_id' => $trade->id,
                'other_user_id' => $trade->from_user_id,
            ]);

            return response()->json($trade->fresh());
        }

        // Double-tap or two near-simultaneous responses to the same trade
        // could otherwise both pass the "status is pending" / "count >= 1"
        // checks before either writes, double-decrementing both cromos (one
        // side can go negative, the other duplicates a sticker it never
        // legitimately received). Locking the trade row serializes
        // concurrent responders — the second one sees 'accepted' already
        // and bails — and locking the cromo rows protects against a
        // *different* trade touching the same stickers at the same moment.
        $result = DB::transaction(function () use ($trade) {
            $locked = AlbumTrade::whereKey($trade->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== 'pending') {
                return 'stale';
            }

            $fromCromo = AlbumCromo::where('group_id', $locked->group_id)
                ->where('user_id', $locked->from_user_id)
                ->where('album_photo_id', $locked->offered_photo_id)
                ->lockForUpdate()
                ->first();
            $toCromo = AlbumCromo::where('group_id', $locked->group_id)
                ->where('user_id', $locked->to_user_id)
                ->where('album_photo_id', $locked->requested_photo_id)
                ->lockForUpdate()
                ->first();

            if (! $fromCromo || $fromCromo->count < 1 || ! $toCromo || $toCromo->count < 1) {
                $locked->update(['status' => 'declined']);

                return 'unavailable';
            }

            $fromCromo->decrement('count');
            $toCromo->decrement('count');

            AlbumCromo::firstOrCreate(
                ['group_id' => $locked->group_id, 'user_id' => $locked->from_user_id, 'album_photo_id' => $locked->requested_photo_id],
                ['count' => 0]
            )->increment('count');

            AlbumCromo::firstOrCreate(
                ['group_id' => $locked->group_id, 'user_id' => $locked->to_user_id, 'album_photo_id' => $locked->offered_photo_id],
                ['count' => 0]
            )->increment('count');

            $locked->update(['status' => 'accepted']);

            return 'accepted';
        });

        if ($result === 'stale') {
            return response()->json(['message' => 'Este intercambio ya no está pendiente.'], 422);
        }

        if ($result === 'unavailable') {
            return response()->json(['message' => 'Alguna de las dos personas ya no tiene ese cromo disponible.'], 422);
        }

        $this->events->log('album.trade_accepted', $request->user(), $trade->group, [
            'trade_id' => $trade->id,
            'other_user_id' => $trade->from_user_id,
        ]);

        return response()->json($trade->fresh());
    }

    public function cancelTrade(Request $request, AlbumTrade $trade): JsonResponse
    {
        $this->authorize('view', $trade->group);

        if ($trade->from_user_id !== $request->user()->id) {
            return response()->json(['message' => 'Solo quien propuso el intercambio puede cancelarlo.'], 403);
        }

        $updated = AlbumTrade::whereKey($trade->id)->where('status', 'pending')->update(['status' => 'cancelled']);
        abort_unless($updated, 422, 'Este intercambio ya no está pendiente.');

        $this->events->log('album.trade_cancelled', $request->user(), $trade->group, [
            'trade_id' => $trade->id,
            'other_user_id' => $trade->to_user_id,
        ]);

        return response()->json($trade->fresh());
    }
}
