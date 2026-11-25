<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Read-only — the streak itself advances as a side effect of posting or
 * uploading a flash (see StreakService, called from PostController and
 * FlashController), not through any action here.
 */
class StreakController extends Controller
{
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'streak' => $user->login_streak,
            'claimed_today' => $user->last_streak_claim_at?->isToday() ?? false,
        ]);
    }
}
