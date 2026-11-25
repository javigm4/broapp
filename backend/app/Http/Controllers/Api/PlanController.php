<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plan\StorePlanRequest;
use App\Http\Requests\Plan\UpdatePlanRequest;
use App\Models\Group;
use App\Models\Plan;
use App\Support\GroupNicknames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;

class PlanController extends Controller
{
    public function index(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $nicknames = GroupNicknames::map($group);

        $plans = $group->plans()
            ->with('creator:id,name,avatar_url')
            ->orderBy('starts_at')
            ->get()
            ->each(fn (Plan $plan) => GroupNicknames::attach($plan->creator, $nicknames));

        return response()->json($plans);
    }

    public function store(StorePlanRequest $request, Group $group): JsonResponse
    {
        $this->authorize('manageContent', $group);

        $plan = Plan::create([
            ...$request->validated(),
            'group_id' => $group->id,
            'created_by' => $request->user()->id,
        ]);

        $plan->load('creator:id,name,avatar_url');
        GroupNicknames::attach($plan->creator, GroupNicknames::map($group));

        return response()->json($plan, 201);
    }

    public function update(UpdatePlanRequest $request, Plan $plan): JsonResponse
    {
        $plan->update($request->validated());

        $plan = $plan->fresh()->load('creator:id,name,avatar_url');
        GroupNicknames::attach($plan->creator, GroupNicknames::map($plan->group));

        return response()->json($plan);
    }

    public function destroy(Plan $plan): JsonResponse
    {
        $this->authorize('manageContent', $plan);

        $plan->delete();

        return response()->json(['message' => 'Plan eliminado.']);
    }

    /**
     * A short-lived signed URL for the .ics download below — calendar apps
     * (iOS/macOS Calendar in particular) open the link directly themselves,
     * with no chance to attach the Sanctum bearer token, hence the signature
     * instead of the usual auth:sanctum guard.
     */
    public function icsLink(Request $request, Plan $plan): JsonResponse
    {
        $this->authorize('view', $plan);

        $url = URL::temporarySignedRoute('plans.ics', now()->addMinutes(30), ['plan' => $plan->id]);

        return response()->json(['url' => $url]);
    }

    public function ics(Plan $plan): Response
    {
        return response($this->buildIcs($plan), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="plan-'.$plan->id.'.ics"',
        ]);
    }

    private function buildIcs(Plan $plan): string
    {
        $escape = fn (?string $value) => $value === null
            ? ''
            : str_replace(["\\", ',', ';', "\n"], ['\\\\', '\\,', '\\;', '\\n'], $value);

        $start = $plan->starts_at->clone()->utc()->format('Ymd\THis\Z');
        $end = ($plan->ends_at ?? $plan->starts_at->clone()->addHour())->clone()->utc()->format('Ymd\THis\Z');
        $stamp = now()->utc()->format('Ymd\THis\Z');

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//BroApp//Plans//ES',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:plan-'.$plan->id.'@broapp.test',
            'DTSTAMP:'.$stamp,
            'DTSTART:'.$start,
            'DTEND:'.$end,
            'SUMMARY:'.$escape($plan->title),
        ];

        if ($plan->description) {
            $lines[] = 'DESCRIPTION:'.$escape($plan->description);
        }

        if ($plan->location) {
            $lines[] = 'LOCATION:'.$escape($plan->location);
        }

        $lines[] = 'END:VEVENT';
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines)."\r\n";
    }
}
