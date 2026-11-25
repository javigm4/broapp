<?php

namespace App\Support;

/**
 * Mirrors frontend/src/app/core/models/notification-label.ts so the wording
 * of a push notification matches what the in-app notification list already
 * says for the same event — keep both in sync when adding a new event type.
 */
class PushMessageFormatter
{
    private const LABELS = [
        'post.created' => 'ha publicado en el grupo',
        'post.commented' => 'ha comentado tu post',
        'post.liked' => 'le ha dado like a tu post',
        'group.member_joined' => 'se ha unido al grupo',
        'vote.created' => 'ha lanzado una votación',
        'group.contract_updated' => 'ha actualizado el contrato',
        'challenge.created' => 'ha creado un nuevo reto',
        'challenge.completed' => 'ha completado un reto',
        'album.pack_opened' => 'ha abierto un sobre',
        'album.photo_added' => 'ha añadido una foto al álbum',
        'album.completed' => 'ha completado el álbum',
        'lost_item.reported' => 'ha reportado un objeto perdido',
        'sos.triggered' => 'ha activado el SOS',
        'checkers.searching' => 'busca rival para una partida de Damas',
        'album.trade_proposed' => 'quiere hacer un intercambio de cromos contigo',
        'album.trade_accepted' => 'ha aceptado tu intercambio de cromos',
        'album.trade_declined' => 'ha rechazado tu intercambio de cromos',
        'album.trade_cancelled' => 'ha cancelado un intercambio de cromos',
    ];

    public static function body(string $type, array $payload): string
    {
        $who = self::actor($payload);

        if ($type === 'post.created' && ($payload['is_anonymous'] ?? false)) {
            return 'Alguien ha subido una confesión anónima';
        }

        if ($type === 'counter.entry_logged') {
            $amount = (float) ($payload['amount'] ?? 0);
            $verb = $amount > 0 ? 'ha aumentado' : 'ha disminuido';
            $name = $payload['counter_name'] ?? 'un contador';

            return "{$who} {$verb} \"{$name}\" en ".abs($amount);
        }

        if ($type === 'proximity.alert') {
            $otherName = $payload['other_user_name'] ?? 'Un colega';
            $band = $payload['band'] ?? '300';

            return "{$otherName} está a menos de {$band} m de ti";
        }

        if ($type === 'vote.created') {
            $question = trim((string) ($payload['question'] ?? ''));

            return $question ? "{$who} ha lanzado una votación: {$question}" : "{$who} ".self::LABELS[$type];
        }

        if ($type === 'group.contract_updated') {
            $version = isset($payload['version']) ? " v{$payload['version']}" : '';

            return "{$who} ha actualizado el contrato{$version}";
        }

        if ($type === 'challenge.created' || $type === 'challenge.completed') {
            $title = trim((string) ($payload['title'] ?? ''));

            return $title ? "{$who} ".self::LABELS[$type].": {$title}" : "{$who} ".self::LABELS[$type];
        }

        if (in_array($type, ['album.pack_opened', 'album.photo_added', 'album.completed'], true)) {
            return "{$who} ".self::LABELS[$type];
        }

        if ($type === 'lost_item.reported') {
            $title = trim((string) ($payload['title'] ?? ''));

            return $title ? "{$who} ha reportado: {$title}" : "{$who} ".self::LABELS[$type];
        }

        if ($type === 'sos.triggered') {
            $from = trim((string) ($payload['triggered_by_name'] ?? 'Un colega'));
            $called = trim((string) ($payload['called_name'] ?? ''));

            return $called ? "{$from} ha activado el SOS — llamando a {$called}" : "{$from} ha activado el SOS";
        }

        if ($type === 'streak.at_risk') {
            $streak = (int) ($payload['streak'] ?? 0);
            $dayWord = $streak === 1 ? 'día' : 'días';

            return "🔥 Tu racha de {$streak} {$dayWord} se rompe esta noche si no subes un post o una historia.";
        }

        if ($type === 'album.free_pack_ready') {
            return '🎁 Tu sobre gratis de hoy sigue sin abrir — pásate por el álbum.';
        }

        if ($type === 'engagement.inactive') {
            return 'Llevas un par de días sin pasarte por aquí — tu grupo sigue vivo, échale un ojo.';
        }

        return isset(self::LABELS[$type]) ? "{$who} ".self::LABELS[$type] : $type;
    }

    /** Mirrors NotificationService.routeFor() on the frontend, for the push's click-through URL. */
    public static function url(string $type, array $payload): string
    {
        $groupId = (int) ($payload['group_id'] ?? 0);

        if ($type === 'vote.created' && $groupId) {
            return "/groups/{$groupId}/votes";
        }

        if ($type === 'group.contract_updated' && $groupId) {
            return "/groups/{$groupId}/contract";
        }

        if (in_array($type, ['challenge.created', 'challenge.completed'], true) && $groupId) {
            return "/groups/{$groupId}/challenges";
        }

        if (in_array($type, [
            'album.pack_opened', 'album.photo_added', 'album.completed',
            'album.trade_proposed', 'album.trade_accepted', 'album.trade_declined', 'album.trade_cancelled',
        ], true) && $groupId) {
            return "/groups/{$groupId}/album";
        }

        if ($type === 'lost_item.reported' && $groupId) {
            return "/groups/{$groupId}/lost-items";
        }

        if ($type === 'sos.triggered' && $groupId) {
            return "/groups/{$groupId}/seguridad";
        }

        if ($type === 'checkers.searching' && $groupId) {
            return "/groups/{$groupId}/games/checkers";
        }

        if ($type === 'album.free_pack_ready' && $groupId) {
            return "/groups/{$groupId}/album";
        }

        if ($type === 'streak.at_risk' || $type === 'engagement.inactive') {
            return '/groups';
        }

        return '/notifications';
    }

    private static function actor(array $payload): string
    {
        return trim((string) ($payload['actor_nickname'] ?? $payload['actor_name'] ?? 'Alguien'));
    }
}
