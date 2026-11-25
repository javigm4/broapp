<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\KarmaHistory;
use App\Support\GroupNicknames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KarmaHistoryController extends Controller
{
    /** Every past month's frozen ranking for this group, newest first, each with the group's average that month. */
    public function index(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $nicknames = GroupNicknames::map($group);

        $rows = KarmaHistory::where('group_id', $group->id)
            ->with('user:id,name,avatar_url')
            ->orderBy('rank')
            ->get();

        $periods = $rows->groupBy('period')
            ->map(function ($periodRows, $period) use ($nicknames) {
                $ranking = $periodRows->map(function (KarmaHistory $row) use ($nicknames) {
                    GroupNicknames::attach($row->user, $nicknames);

                    return [
                        'rank' => $row->rank,
                        'user_id' => $row->user_id,
                        'name' => $row->user->nickname ?: $row->user->name,
                        'avatar_url' => $row->user->avatar_url,
                        'karma_points' => $row->karma_points,
                    ];
                })->values();

                return [
                    'period' => $period,
                    'average' => round($periodRows->avg('karma_points'), 1),
                    'ranking' => $ranking,
                ];
            })
            ->sortByDesc('period')
            ->values();

        return response()->json($periods);
    }
}
