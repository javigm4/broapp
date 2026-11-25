<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Post\StorePhotoChainChallengeRequest;
use App\Models\Group;
use App\Models\PhotoChainChallenge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PhotoChainController extends Controller
{
    public function index(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $challenges = $group->photoChainChallenges()
            ->with(['creator:id,name,avatar_url', 'posts.author:id,name,avatar_url'])
            ->latest()
            ->get();

        return response()->json($challenges);
    }

    public function store(StorePhotoChainChallengeRequest $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $challenge = PhotoChainChallenge::create([
            ...$request->validated(),
            'group_id' => $group->id,
            'created_by' => $request->user()->id,
        ]);

        return response()->json($challenge->load('creator:id,name,avatar_url'), 201);
    }
}
