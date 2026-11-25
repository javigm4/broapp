<?php

namespace App\Services;

use App\Models\Group;
use App\Models\GroupMember;
use App\Models\ProximityState;
use App\Support\GroupNicknames;

/**
 * Phase 8's proximity alert: when two opted-in members of the same group
 * are within config('broapp.proximity_alert_meters') (500m by default) of
 * each other, both get notified — and again every time they close another
 * BAND_STEP_METERS (100m) on top of that, down to point-blank. See bands()
 * and isCloserBand(), which is what stops every ping from re-notifying.
 */
class ProximityService
{
    private const BAND_STEP_METERS = 100;

    public function __construct(private NotificationDispatcher $notifications) {}

    /** ['500' => 500, '400' => 400, ..., '100' => 100], furthest first. */
    private function bands(): array
    {
        $max = (int) config('broapp.proximity_alert_meters', 500);
        $bands = [];

        for ($meters = $max; $meters >= self::BAND_STEP_METERS; $meters -= self::BAND_STEP_METERS) {
            $bands[(string) $meters] = $meters;
        }

        return $bands;
    }

    /** Call after $moved's location is saved — checks it against every other sharing member of the group. */
    public function checkAfterUpdate(Group $group, GroupMember $moved): void
    {
        $others = $group->memberships()
            ->where('user_id', '!=', $moved->user_id)
            ->where('share_location', true)
            ->whereNotNull('last_latitude')
            ->whereNotNull('last_longitude')
            ->where('location_updated_at', '>=', now()->subMinutes(10))
            ->get();

        foreach ($others as $other) {
            $this->checkPair($group, $moved, $other);
        }
    }

    private function checkPair(Group $group, GroupMember $a, GroupMember $b): void
    {
        $distance = $this->distanceMeters(
            $a->last_latitude, $a->last_longitude,
            $b->last_latitude, $b->last_longitude
        );

        // bands() runs furthest-to-closest (500..100); keep overwriting so the
        // last (tightest) band the distance still fits in is what sticks.
        $band = null;
        foreach ($this->bands() as $key => $meters) {
            if ($distance <= $meters) {
                $band = $key;
            }
        }

        $lowId = min($a->user_id, $b->user_id);
        $highId = max($a->user_id, $b->user_id);

        $state = ProximityState::firstOrCreate(
            ['group_id' => $group->id, 'user_low_id' => $lowId, 'user_high_id' => $highId],
            ['band' => null]
        );

        if ($this->isCloserBand($band, $state->band)) {
            $nicknames = GroupNicknames::map($group);

            $this->notifications->notifyOne($a->user, 'proximity.alert', [
                'group_id' => $group->id,
                'other_user_id' => $b->user_id,
                'other_user_name' => $nicknames[$b->user_id] ?? $b->user->name,
                'band' => (int) $band,
            ]);
            $this->notifications->notifyOne($b->user, 'proximity.alert', [
                'group_id' => $group->id,
                'other_user_id' => $a->user_id,
                'other_user_name' => $nicknames[$a->user_id] ?? $a->user->name,
                'band' => (int) $band,
            ]);
        }

        $state->update(['band' => $band]);
    }

    /** null is furthest; otherwise a smaller meter value means closer. Only a move to a strictly closer band re-fires the alert. */
    private function isCloserBand(?string $new, ?string $old): bool
    {
        if ($new === null) {
            return false;
        }

        return $old === null || (int) $new < (int) $old;
    }

    public function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $sinLat = sin($dLat / 2);
        $sinLon = sin($dLon / 2);

        $a = $sinLat ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * $sinLon ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
