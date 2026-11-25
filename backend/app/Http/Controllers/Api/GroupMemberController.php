<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Group\UpdateMemberRoleRequest;
use App\Models\Group;
use App\Models\User;
use App\Services\EventLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GroupMemberController extends Controller
{
    public function __construct(private EventLogger $events) {}

    public function index(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        return response()->json($group->members()->get());
    }

    public function updateRole(UpdateMemberRoleRequest $request, Group $group, User $member): JsonResponse
    {
        $membership = $group->memberships()->where('user_id', $member->id)->firstOrFail();
        $newRole = $request->validated('role');

        if ($member->id === $group->super_admin_id && $newRole !== 'admin') {
            return response()->json(['message' => 'No se puede quitar el admin supremo. Solo puede ceder el puesto saliendo del grupo.'], 422);
        }

        if ($membership->isAdmin() && $group->memberships()->where('role', 'admin')->count() === 1 && $newRole !== 'admin') {
            return response()->json(['message' => 'El grupo debe tener al menos un admin.'], 422);
        }

        if ($newRole === 'admin' && ! $membership->isAdmin()) {
            // A fresh promotion — record who did it and when, for supreme-admin succession later.
            $membership->update(['role' => $newRole, 'promoted_by' => $request->user()->id, 'promoted_at' => now()]);
        } elseif ($newRole !== 'admin') {
            $membership->update(['role' => $newRole, 'promoted_by' => null, 'promoted_at' => null]);
        }

        return response()->json($membership->fresh());
    }

    /** Admin sets/clears a member's display nickname within this group. */
    public function updateNickname(Request $request, Group $group, User $member): JsonResponse
    {
        $this->authorize('manageMembers', $group);

        $data = $request->validate(['nickname' => ['nullable', 'string', 'max:60']]);

        $membership = $group->memberships()->where('user_id', $member->id)->firstOrFail();
        $membership->update(['nickname' => $data['nickname']]);

        return response()->json($membership->fresh());
    }

    /** Admin-only: grants (or takes away, via a negative amount) karma to any member, including themselves. */
    public function updateKarma(Request $request, Group $group, User $member): JsonResponse
    {
        $this->authorize('manageMembers', $group);

        $data = $request->validate(['amount' => ['required', 'integer', 'min:-1000', 'max:1000']]);

        $membership = $group->memberships()->where('user_id', $member->id)->firstOrFail();
        $membership->increment('karma_points', $data['amount']);

        $this->events->log('karma.granted', $request->user(), $group, [
            'target_user_id' => $member->id,
            'amount' => $data['amount'],
        ]);

        return response()->json($membership->fresh());
    }

    /**
     * A member hides/shows the group's wallpaper for themselves only — the
     * wallpaper itself (set by an admin via GroupController::update) is
     * unaffected for everyone else.
     */
    public function updateWallpaperVisibility(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $membership = $group->memberships()->where('user_id', $request->user()->id)->firstOrFail();
        $membership->update(['hide_wallpaper' => $request->boolean('hidden')]);

        return response()->json($membership->fresh());
    }

    public function destroy(Request $request, Group $group, User $member): JsonResponse
    {
        $isSelf = $request->user()->id === $member->id;

        if (! $isSelf) {
            $this->authorize('manageMembers', $group);

            if ($member->id === $group->super_admin_id) {
                return response()->json(['message' => 'No puedes expulsar al admin supremo.'], 403);
            }
        }

        $membership = $group->memberships()->where('user_id', $member->id)->firstOrFail();

        if ($membership->isAdmin() && $group->memberships()->where('role', 'admin')->count() === 1) {
            return response()->json(['message' => 'El grupo debe tener al menos un admin. Asigna otro admin antes de salir.'], 422);
        }

        if ($member->id === $group->super_admin_id) {
            $this->handSuperAdminOff($group, $member->id);
        }

        $membership->delete();

        return response()->json(['message' => $isSelf ? 'Has salido del grupo.' : 'Miembro expulsado.']);
    }

    /**
     * The supreme admin is leaving — pass the title to "the first admin they
     * designated" (earliest member they personally promoted). If they never
     * promoted anyone directly, fall back to the longest-serving remaining
     * admin. The "at least one admin" guard in destroy() runs before this, so
     * a candidate is always available here.
     */
    private function handSuperAdminOff(Group $group, int $departingUserId): void
    {
        $successor = $group->memberships()
            ->where('role', 'admin')
            ->where('user_id', '!=', $departingUserId)
            ->where('promoted_by', $departingUserId)
            ->orderBy('promoted_at')
            ->first();

        if (! $successor) {
            $successor = $group->memberships()
                ->where('role', 'admin')
                ->where('user_id', '!=', $departingUserId)
                ->orderByRaw('promoted_at IS NULL, promoted_at ASC')
                ->orderBy('joined_at')
                ->first();
        }

        if ($successor) {
            $group->update(['super_admin_id' => $successor->user_id]);
        }
    }
}
