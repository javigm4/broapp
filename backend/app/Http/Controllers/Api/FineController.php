<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fine\StoreFineRequest;
use App\Models\Fine;
use App\Models\Group;
use App\Models\Vote;
use App\Support\GroupNicknames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FineController extends Controller
{
    public function index(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $nicknames = GroupNicknames::map($group);

        $fines = $group->fines()
            ->with(['accused:id,name,avatar_url', 'accuser:id,name,avatar_url', 'vote'])
            ->latest()
            ->get()
            ->each(function (Fine $fine) use ($nicknames) {
                GroupNicknames::attach($fine->accused, $nicknames);
                GroupNicknames::attach($fine->accuser, $nicknames);
            });

        return response()->json($fines);
    }

    public function store(StoreFineRequest $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        if ((int) $request->validated('user_id') === $request->user()->id) {
            return response()->json(['message' => 'No puedes multarte a ti mismo.'], 422);
        }

        $isMember = $group->memberships()->where('user_id', $request->validated('user_id'))->exists();
        if (! $isMember) {
            return response()->json(['message' => 'El acusado debe ser miembro del grupo.'], 422);
        }

        $fine = Fine::create([
            ...$request->validated(),
            'group_id' => $group->id,
            'created_by' => $request->user()->id,
            'status' => 'pendiente',
        ]);

        $fine->load(['accused:id,name,avatar_url', 'accuser:id,name,avatar_url']);
        $nicknames = GroupNicknames::map($group);
        GroupNicknames::attach($fine->accused, $nicknames);
        GroupNicknames::attach($fine->accuser, $nicknames);

        return response()->json($fine, 201);
    }

    public function accept(Request $request, Fine $fine): JsonResponse
    {
        $this->authorize('respond', $fine);

        $fine->update(['status' => 'aceptada']);

        return response()->json($fine->fresh());
    }

    public function appeal(Request $request, Fine $fine): JsonResponse
    {
        $this->authorize('respond', $fine);

        $accusedDisplayName = GroupNicknames::map($fine->group)[$fine->accused->id] ?? $fine->accused->name;

        $vote = Vote::create([
            'group_id' => $fine->group_id,
            'created_by' => $request->user()->id,
            'question' => "¿Se mantiene la multa a {$accusedDisplayName} por: \"{$fine->reason}\"?",
            'options' => ['Mantener la multa', 'Anular la multa'],
            'type' => 'fine_appeal',
            'context_type' => 'fine_appeal',
            'context_id' => $fine->id,
            'expires_at' => now()->addDays(2),
        ]);

        $fine->update(['status' => 'apelada', 'vote_id' => $vote->id]);

        return response()->json($fine->fresh(['vote']));
    }
}
