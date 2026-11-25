<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Flash;
use App\Models\Group;
use App\Models\Notification;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use App\Support\GroupNicknames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private const TYPES = ['post', 'comment', 'flash', 'user'];

    /**
     * Reports a piece of content (or a person directly) to the group's admins. There's no
     * separate moderation queue UI beyond ReportController::index() below — admins already have
     * the power to delete posts/comments/photos and kick members, this just gets a report in
     * front of them so they know to use it.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'group_id' => ['required', 'integer', 'exists:groups,id'],
            'reportable_type' => ['required', 'string', 'in:'.implode(',', self::TYPES)],
            'reportable_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $group = Group::findOrFail($data['group_id']);
        $this->authorize('view', $group);

        $reportable = $this->resolveReportable($group, $data['reportable_type'], $data['reportable_id']);
        if ($reportable === false) {
            return response()->json(['message' => 'No se ha encontrado lo que intentas reportar en este grupo.'], 422);
        }

        $report = Report::create([
            'group_id' => $group->id,
            'reporter_id' => $request->user()->id,
            'reported_user_id' => $data['reportable_type'] === 'user' ? $data['reportable_id'] : $reportable?->user_id,
            'reportable_type' => $data['reportable_type'],
            'reportable_id' => $data['reportable_id'],
            'reason' => $data['reason'],
        ]);

        // The whole point of reporting (vs. just the admin notification below, which an admin
        // might not see for hours) is that it acts immediately — nobody else in the group sees
        // the content again until an admin restores it or deletes it for good.
        $reportable?->update(['hidden_at' => now()]);

        $this->notifyAdmins($group, $request->user(), $report);

        return response()->json(['message' => 'Hecho — ya no es visible para el resto del grupo. Avisamos a los administradores.'], 201);
    }

    /** Admin-only: the group's pending reports, oldest first so nothing sits ignored at the bottom. */
    public function index(Request $request, Group $group): JsonResponse
    {
        $this->authorize('manageContent', $group);

        $nicknames = GroupNicknames::map($group);

        $reports = $group->reports()
            ->where('status', 'pending')
            ->with(['reporter:id,name,avatar_url', 'reportedUser:id,name,avatar_url'])
            ->oldest()
            ->get()
            ->each(function (Report $report) use ($nicknames) {
                GroupNicknames::attach($report->reporter, $nicknames);
                GroupNicknames::attach($report->reportedUser, $nicknames);
            });

        return response()->json($reports);
    }

    /**
     * "Reviewed" always means restoring it — an admin who actually wants the content gone uses
     * the ordinary post/comment/flash delete button (already admin-authorized everywhere) instead,
     * which deletes it outright and marks any reports for it reviewed on its own (see each
     * controller's destroy()). This endpoint is purely for the "false alarm, bring it back" case.
     */
    public function markReviewed(Request $request, Report $report): JsonResponse
    {
        $this->authorize('manageContent', $report->group);

        $reportable = $this->resolveReportable($report->group, $report->reportable_type, $report->reportable_id);
        $reportable?->update(['hidden_at' => null]);

        $report->update(['status' => 'reviewed']);

        return response()->json($report);
    }

    /** @return Post|Comment|Flash|null|false the content model, null for a 'user' report (nothing to hide), or false if not found/not in this group. */
    private function resolveReportable(Group $group, string $type, int $id): Post|Comment|Flash|null|false
    {
        return match ($type) {
            'post' => ($post = Post::find($id)) && $post->group_id === $group->id ? $post : false,
            'comment' => ($comment = Comment::with('post')->find($id)) && $comment->post?->group_id === $group->id
                ? $comment
                : false,
            'flash' => ($flash = Flash::find($id)) && $flash->group_id === $group->id ? $flash : false,
            'user' => ($user = User::find($id)) && $group->memberships()->where('user_id', $user->id)->exists()
                ? null
                : false,
            default => false,
        };
    }

    private function notifyAdmins(Group $group, User $reporter, Report $report): void
    {
        $adminIds = $group->memberships()->where('role', 'admin')->pluck('user_id');
        $nickname = GroupNicknames::map($group)[$reporter->id] ?? null;

        foreach ($adminIds as $adminId) {
            Notification::create([
                'user_id' => $adminId,
                'type' => 'report.created',
                'payload' => [
                    'group_id' => $group->id,
                    'report_id' => $report->id,
                    'actor_name' => $reporter->name,
                    'actor_nickname' => $nickname,
                    'reportable_type' => $report->reportable_type,
                ],
            ]);
        }
    }
}
