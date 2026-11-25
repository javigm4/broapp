<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\ProximityState;
use App\Services\ProximityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function __construct(private ProximityService $proximity) {}

    /** Members opt in/out per group — turning it off also forgets their last fix and any pending proximity state. */
    public function updateSharing(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $data = $request->validate(['enabled' => ['required', 'boolean']]);
        $membership = $group->memberships()->where('user_id', $request->user()->id)->firstOrFail();

        $membership->update([
            'share_location' => $data['enabled'],
            ...(! $data['enabled'] ? [
                'last_latitude' => null,
                'last_longitude' => null,
                'location_updated_at' => null,
            ] : []),
        ]);

        if (! $data['enabled']) {
            ProximityState::where('group_id', $group->id)
                ->where(fn ($q) => $q->where('user_low_id', $request->user()->id)->orWhere('user_high_id', $request->user()->id))
                ->update(['band' => null]);
        }

        return response()->json($membership->fresh());
    }

    public function update(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $membership = $group->memberships()->where('user_id', $request->user()->id)->firstOrFail();

        if (! $membership->share_location) {
            return response()->json(['message' => 'Antes activa "Compartir mi ubicación" en este grupo.'], 422);
        }

        $membership->update([
            'last_latitude' => $data['latitude'],
            'last_longitude' => $data['longitude'],
            'location_updated_at' => now(),
        ]);

        $this->proximity->checkAfterUpdate($group, $membership->fresh());

        return response()->json(['message' => 'Ubicación actualizada.']);
    }

    /** The map's data source: everyone currently sharing, with a recent-enough fix. */
    public function index(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $locations = $group->memberships()
            ->where('share_location', true)
            ->whereNotNull('last_latitude')
            ->where('location_updated_at', '>=', now()->subMinutes(10))
            ->with('user:id,name,avatar_url')
            ->get()
            ->map(fn ($membership) => [
                'user_id' => $membership->user_id,
                'name' => $membership->user->name,
                'avatar_url' => $membership->user->avatar_url,
                'latitude' => $membership->last_latitude,
                'longitude' => $membership->last_longitude,
                'updated_at' => $membership->location_updated_at,
                'is_me' => $membership->user_id === $request->user()->id,
            ])
            ->values();

        return response()->json($locations);
    }
}
