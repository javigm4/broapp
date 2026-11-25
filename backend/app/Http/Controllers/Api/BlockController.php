<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Blocking is global, not per-group — two people either see each other across every shared
 * group or neither does. Simpler to reason about than a per-group block, and matches how
 * people actually expect "block" to work on any other app.
 */
class BlockController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $blocked = $request->user()->blockedUsers()
            ->select('users.id', 'users.name', 'users.avatar_url')
            ->get();

        return response()->json($blocked);
    }

    public function store(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'No puedes bloquearte a ti mismo.'], 422);
        }

        UserBlock::firstOrCreate([
            'blocker_id' => $request->user()->id,
            'blocked_id' => $user->id,
        ]);

        return response()->json(['message' => 'Usuario bloqueado. Ya no veréis el contenido del otro.']);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        UserBlock::where('blocker_id', $request->user()->id)
            ->where('blocked_id', $user->id)
            ->delete();

        return response()->json(['message' => 'Usuario desbloqueado.']);
    }
}
