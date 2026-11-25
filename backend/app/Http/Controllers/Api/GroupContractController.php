<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\GroupContractAcceptance;
use App\Services\EventLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GroupContractController extends Controller
{
    public function __construct(private EventLogger $events) {}

    /**
     * Null when the group has no contract — "si no está hecho no sale nada".
     * needs_acceptance tells the frontend whether to show the read+accept
     * prompt: true when there's a contract the current user hasn't accepted
     * at its current version yet (new member, or the admin just changed it).
     */
    public function show(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $contract = $group->contract;

        if (! $contract) {
            return response()->json(null);
        }

        $acceptance = GroupContractAcceptance::where('group_id', $group->id)
            ->where('user_id', $request->user()->id)
            ->first();

        return response()->json([
            ...$contract->toArray(),
            'needs_acceptance' => ($acceptance?->version ?? 0) < $contract->version,
        ]);
    }

    public function update(Request $request, Group $group): JsonResponse
    {
        $this->authorize('manageContent', $group);

        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);

        $contract = $group->contract()->updateOrCreate([], [
            'body' => $data['body'],
            'updated_by' => $request->user()->id,
            'version' => $group->contract ? $group->contract->version + 1 : 1,
        ]);

        // Whoever just wrote it doesn't need to be prompted to accept their own text.
        GroupContractAcceptance::updateOrCreate(
            ['group_id' => $group->id, 'user_id' => $request->user()->id],
            ['version' => $contract->version, 'accepted_at' => now()]
        );

        $this->events->log('group.contract_updated', $request->user(), $group, [
            'group_id' => $group->id,
            'version' => $contract->version,
            'body' => $contract->body,
        ]);

        return response()->json([...$contract->fresh()->toArray(), 'needs_acceptance' => false]);
    }

    public function accept(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $contract = $group->contract;

        if (! $contract) {
            return response()->json(['message' => 'Este grupo no tiene contrato.'], 404);
        }

        GroupContractAcceptance::updateOrCreate(
            ['group_id' => $group->id, 'user_id' => $request->user()->id],
            ['version' => $contract->version, 'accepted_at' => now()]
        );

        return response()->json(['message' => 'Contrato aceptado.']);
    }
}
