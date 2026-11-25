<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LostItem\StoreLostItemRequest;
use App\Models\Group;
use App\Models\LostItem;
use App\Services\EventLogger;
use App\Support\GroupNicknames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LostItemController extends Controller
{
    public function __construct(private EventLogger $events) {}

    public function index(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $nicknames = GroupNicknames::map($group);

        $items = $group->lostItems()
            ->with(['reporter:id,name,avatar_url', 'recoverer:id,name,avatar_url'])
            ->latest()
            ->get()
            ->each(function (LostItem $item) use ($nicknames) {
                GroupNicknames::attach($item->reporter, $nicknames);
                GroupNicknames::attach($item->recoverer, $nicknames);
            });

        return response()->json($items);
    }

    public function store(StoreLostItemRequest $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $item = LostItem::create([
            ...$request->validated(),
            'group_id' => $group->id,
            'reported_by' => $request->user()->id,
        ]);

        $this->events->log('lost_item.reported', $request->user(), $group, [
            'lost_item_id' => $item->id,
            'title' => $item->title,
        ]);

        $item->load('reporter:id,name,avatar_url');
        GroupNicknames::attach($item->reporter, GroupNicknames::map($group));

        return response()->json($item, 201);
    }

    public function markRecovered(Request $request, LostItem $item): JsonResponse
    {
        $this->authorize('view', $item);

        $item->update([
            'status' => 'recuperado',
            'recovered_by' => $request->user()->id,
            'recovered_at' => now(),
        ]);

        $item = $item->fresh()->load(['reporter:id,name,avatar_url', 'recoverer:id,name,avatar_url']);
        $nicknames = GroupNicknames::map($item->group);
        GroupNicknames::attach($item->reporter, $nicknames);
        GroupNicknames::attach($item->recoverer, $nicknames);

        return response()->json($item);
    }
}
