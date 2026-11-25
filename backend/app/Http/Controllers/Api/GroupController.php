<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Group\JoinGroupRequest;
use App\Http\Requests\Group\StoreGroupRequest;
use App\Http\Requests\Group\UpdateGroupRequest;
use App\Models\Group;
use App\Models\GroupInvite;
use App\Services\EventLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GroupController extends Controller
{
    public function __construct(private EventLogger $events) {}

    public function index(Request $request): JsonResponse
    {
        $groups = $request->user()->groups()->withCount('members')->get();

        return response()->json($groups);
    }

    public function store(StoreGroupRequest $request): JsonResponse
    {
        $this->authorize('create', Group::class);

        $group = DB::transaction(function () use ($request) {
            $group = Group::create([
                ...$request->validated(),
                'created_by' => $request->user()->id,
                'super_admin_id' => $request->user()->id,
            ]);

            $group->members()->attach($request->user()->id, [
                'role' => 'admin',
                'promoted_at' => now(),
                'joined_at' => now(),
            ]);

            GroupInvite::create([
                'group_id' => $group->id,
                'code' => GroupInvite::makeUnique(),
                'created_by' => $request->user()->id,
            ]);

            return $group;
        });

        return response()->json($group->load('invite'), 201);
    }

    public function show(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $group->load([
            'members' => fn ($q) => $q->select('users.id', 'name', 'avatar_url')->withPivot('role', 'nickname', 'karma_points', 'joined_at'),
            'invite',
        ]);
        $group->setRelation('pivot', $group->memberships()->where('user_id', $request->user()->id)->first(['role', 'nickname', 'karma_points', 'hide_wallpaper', 'share_location', 'joined_at']));

        return response()->json($group);
    }

    public function update(UpdateGroupRequest $request, Group $group): JsonResponse
    {
        $group->update($request->validated());

        return response()->json($group);
    }

    public function destroy(Request $request, Group $group): JsonResponse
    {
        $this->authorize('delete', $group);

        $group->delete();

        return response()->json(['message' => 'Grupo eliminado.']);
    }

    public function join(JoinGroupRequest $request): JsonResponse
    {
        $invite = GroupInvite::where('code', strtoupper($request->validated('code')))->first();

        if (! $invite || $invite->isExpired()) {
            return response()->json(['message' => 'Código de invitación no válido o caducado.'], 404);
        }

        $group = $invite->group;

        if ($group->members()->where('user_id', $request->user()->id)->exists()) {
            return response()->json(['message' => 'Ya eres miembro de este grupo.'], 409);
        }

        $group->members()->attach($request->user()->id, [
            'role' => 'member',
            'joined_at' => now(),
        ]);

        $this->events->log('group.member_joined', $request->user(), $group, ['user_id' => $request->user()->id]);

        return response()->json($group->load('members'));
    }

    public function regenerateInvite(Request $request, Group $group): JsonResponse
    {
        $this->authorize('manageMembers', $group);

        $group->invite()->updateOrCreate([], [
            'code' => GroupInvite::makeUnique(),
            'created_by' => $request->user()->id,
            'expires_at' => $request->input('expires_in_hours')
                ? now()->addHours((int) $request->input('expires_in_hours'))
                : null,
        ]);

        return response()->json($group->invite()->first());
    }
}
