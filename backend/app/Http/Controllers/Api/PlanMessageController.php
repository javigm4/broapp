<?php

namespace App\Http\Controllers\Api;

use App\Events\PlanMessageSent;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Support\GroupNicknames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlanMessageController extends Controller
{
    public function index(Request $request, Plan $plan): JsonResponse
    {
        $this->authorize('view', $plan);

        $messages = $plan->messages()->with('author:id,name,avatar_url')->get();
        $nicknames = GroupNicknames::map($plan->group);
        $messages->each(fn ($message) => GroupNicknames::attach($message->author, $nicknames));

        return response()->json($messages->reverse()->values());
    }

    public function store(Request $request, Plan $plan): JsonResponse
    {
        $this->authorize('view', $plan);

        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $message = $plan->messages()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        $message->load('author:id,name,avatar_url');
        GroupNicknames::attach($message->author, GroupNicknames::map($plan->group));

        try {
            broadcast(new PlanMessageSent($message))->toOthers();
        } catch (\Throwable $exception) {
            report($exception);
        }

        return response()->json($message, 201);
    }
}
