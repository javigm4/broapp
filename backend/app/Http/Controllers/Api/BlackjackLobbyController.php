<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Services\BlackjackTableQueue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BlackjackLobbyController extends Controller
{
    public function __construct(private BlackjackTableQueue $queue) {}

    public function show(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);
        $lobby = $this->queue->resolveIfTimedOut($this->queue->getOrCreate($group));

        return response()->json(['lobby' => $this->queue->present($lobby)]);
    }

    public function join(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);
        $lobby = $this->queue->join($group, $request->user());

        return response()->json(['lobby' => $this->queue->present($lobby)]);
    }

    public function leave(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);
        $this->queue->leave($group, $request->user());

        return response()->json(['ok' => true]);
    }
}
