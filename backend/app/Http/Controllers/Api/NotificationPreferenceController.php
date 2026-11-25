<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotificationPreference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationPreferenceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $existing = NotificationPreference::where('user_id', $request->user()->id)->pluck('enabled', 'event_type');

        $preferences = collect(NotificationPreference::TYPES)->map(fn (string $type) => [
            'event_type' => $type,
            'enabled' => $existing->get($type, true),
        ]);

        return response()->json($preferences->values());
    }

    public function update(Request $request, string $eventType): JsonResponse
    {
        if (! in_array($eventType, NotificationPreference::TYPES, true)) {
            return response()->json(['message' => 'Tipo de evento desconocido.'], 422);
        }

        $data = $request->validate(['enabled' => ['required', 'boolean']]);

        $preference = NotificationPreference::updateOrCreate(
            ['user_id' => $request->user()->id, 'event_type' => $eventType],
            ['enabled' => $data['enabled']]
        );

        return response()->json($preference);
    }
}
