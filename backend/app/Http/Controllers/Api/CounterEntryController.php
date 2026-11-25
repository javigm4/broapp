<?php

namespace App\Http\Controllers\Api;

use App\Events\CounterEntryLogged;
use App\Http\Controllers\Controller;
use App\Http\Requests\Counter\StoreCounterEntryRequest;
use App\Models\Counter;
use App\Services\EventLogger;
use App\Support\GroupNicknames;
use Illuminate\Http\JsonResponse;

class CounterEntryController extends Controller
{
    public function __construct(private EventLogger $events) {}

    public function index(Counter $counter): JsonResponse
    {
        $this->authorize('view', $counter);

        $entries = $counter->entries()
            ->with('user:id,name,avatar_url')
            ->latest()
            ->limit(50)
            ->get();

        $nicknames = GroupNicknames::map($counter->group);
        $entries->each(fn ($entry) => GroupNicknames::attach($entry->user, $nicknames));

        return response()->json($entries);
    }

    public function store(StoreCounterEntryRequest $request, Counter $counter): JsonResponse
    {
        $this->authorize('addEntry', $counter);

        $entry = $counter->entries()->create([
            'user_id' => $request->user()->id,
            'amount' => $request->validated('amount') ?? 1,
            'note' => $request->validated('note'),
        ]);

        try {
            broadcast(new CounterEntryLogged($counter, $entry))->toOthers();
        } catch (\Throwable $exception) {
            report($exception);
        }
        $this->events->log('counter.entry_logged', $request->user(), $counter->group, [
            'counter_id' => $counter->id,
            'counter_name' => $counter->name,
            'amount' => $entry->amount,
        ]);

        $entry->load('user:id,name,avatar_url');
        GroupNicknames::attach($entry->user, GroupNicknames::map($counter->group));

        return response()->json([
            'entry' => $entry,
            'total' => $counter->total(),
            'streak' => $counter->currentStreak(),
        ], 201);
    }
}
