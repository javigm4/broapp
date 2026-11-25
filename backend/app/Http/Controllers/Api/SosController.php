<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Services\EventLogger;
use App\Services\ProximityService;
use App\Support\GroupNicknames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SosController extends Controller
{
    public function __construct(
        private ProximityService $proximity,
        private EventLogger $events
    ) {}

    /**
     * Finds whoever in the group is physically closest to the caller right
     * now and hands back their phone number so the app can launch a native
     * call — plus logs an event that alerts everyone else in the group too,
     * in case the nearest person doesn't pick up.
     */
    public function trigger(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $data = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $origin = $this->resolveOrigin($request, $group, $data);

        if (! $origin) {
            return response()->json([
                'message' => 'No sabemos dónde estás. Activa "Compartir mi ubicación" o inténtalo de nuevo.',
            ], 422);
        }

        $candidates = $group->memberships()
            ->where('user_id', '!=', $request->user()->id)
            ->where('share_location', true)
            ->whereNotNull('last_latitude')
            ->where('location_updated_at', '>=', now()->subMinutes(10))
            ->with('user:id,name,phone')
            ->get()
            ->filter(fn ($membership) => filled($membership->user?->phone));

        if ($candidates->isEmpty()) {
            return response()->json([
                'message' => 'Nadie del grupo tiene teléfono y ubicación reciente compartida ahora mismo.',
            ], 422);
        }

        $nearest = $candidates
            ->map(fn ($membership) => [
                'membership' => $membership,
                'distance' => $this->proximity->distanceMeters(
                    $origin['latitude'],
                    $origin['longitude'],
                    (float) $membership->last_latitude,
                    (float) $membership->last_longitude
                ),
            ])
            ->sortBy('distance')
            ->first();

        $nearestUser = $nearest['membership']->user;
        $nicknames = GroupNicknames::map($group);

        $this->events->log('sos.triggered', $request->user(), $group, [
            'group_id' => $group->id,
            'triggered_by_name' => $nicknames[$request->user()->id] ?? $request->user()->name,
            'called_user_id' => $nearestUser->id,
            'called_name' => $nicknames[$nearestUser->id] ?? $nearestUser->name,
        ]);

        return response()->json([
            'name' => $nearestUser->name,
            'phone' => $nearestUser->phone,
            'distance_meters' => round($nearest['distance']),
        ]);
    }

    /**
     * Prefers the fresh GPS fix the app just took. If the device couldn't get
     * one in time (poor signal, a stuck background watch, permission hiccups
     * — exactly the moments an SOS button most needs to still work), falls
     * back to the caller's own last shared fix instead of failing outright.
     *
     * @return array{latitude: float, longitude: float}|null
     */
    private function resolveOrigin(Request $request, Group $group, array $data): ?array
    {
        if (isset($data['latitude'], $data['longitude'])) {
            return ['latitude' => (float) $data['latitude'], 'longitude' => (float) $data['longitude']];
        }

        $own = $group->memberships()
            ->where('user_id', $request->user()->id)
            ->where('share_location', true)
            ->whereNotNull('last_latitude')
            ->where('location_updated_at', '>=', now()->subMinutes(30))
            ->first();

        if (! $own) {
            return null;
        }

        return ['latitude' => (float) $own->last_latitude, 'longitude' => (float) $own->last_longitude];
    }
}
