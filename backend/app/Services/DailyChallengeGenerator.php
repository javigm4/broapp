<?php

namespace App\Services;

use App\Events\PostPublished;
use App\Models\Challenge;
use App\Models\Group;
use App\Models\Post;

/**
 * A lighter, no-AI counterpart to WeeklyChallengeGenerator — one random
 * group-wide dare per group per day, drawn from a fixed pool instead of a
 * Gemini call, so it can run every day without an API cost or diluting the
 * weekly challenge's karma economy (hence the smaller reward range). Safe
 * to re-run the same day: a group that already got one today is skipped.
 */
class DailyChallengeGenerator
{
    private const MIN_KARMA = 2;
    private const MAX_KARMA = 3;

    private const POOL = [
        ['title' => 'Manda un meme al grupo', 'description' => 'El primero en mandar un meme random al chat se lleva el mérito del día.'],
        ['title' => 'Foto de lo que estés comiendo ahora', 'description' => 'No vale buscar algo decente en Google, tiene que ser tu plato real de ahora mismo.'],
        ['title' => 'Sube una historia antes de medianoche', 'description' => 'Lo que sea, de lo que sea — solo hay que subirla.'],
        ['title' => 'Reta a alguien del grupo a una partida de Damas', 'description' => 'Desde "Juegos" del grupo. Gane quien gane, el reto ya está cumplido por retar.'],
        ['title' => 'Comparte una canción que no puedas parar de escuchar', 'description' => 'Ponla en el feed, con o sin explicación.'],
        ['title' => 'Publica la foto más random de tu galería', 'description' => 'Sin pensarlo ni elegir con cuidado — la que salga.'],
        ['title' => 'Dale like a los últimos 5 posts del grupo', 'description' => 'Repasa el feed un poco hacia atrás y deja algo de cariño.'],
        ['title' => 'Describe tu día de hoy en un solo emoji', 'description' => 'Publícalo en el feed y que el grupo adivine por qué.'],
        ['title' => 'Haz una pregunta random en el feed', 'description' => 'Cualquier cosa, para que el grupo conteste.'],
        ['title' => 'Cuenta una anécdota random de hace años', 'description' => 'Da igual lo tonta que sea.'],
        ['title' => 'Publica un selfie con la cara más rara que sepas poner', 'description' => 'Sin filtros, sin segundas tomas.'],
        ['title' => 'Propón un plan para quedar esta semana', 'description' => 'Puedes crearlo directamente en "Planes" del grupo.'],
        ['title' => 'Suma algo a cualquier contador del grupo', 'description' => 'El que sea, con que lo muevas vale.'],
        ['title' => 'Publica un post dando los buenos días al grupo', 'description' => 'Lo más informal posible.'],
        ['title' => 'Cuenta cuál ha sido tu mejor momento de esta semana', 'description' => 'Aunque sea una tontería.'],
        ['title' => 'Dile a alguien del grupo por qué mola', 'description' => 'Un comentario o un post, lo que prefieras.'],
        ['title' => 'Abre un sobre de cromos del álbum hoy', 'description' => 'El gratuito cuenta igual que el de pago.'],
        ['title' => 'Manda la última foto que hiciste con el móvil', 'description' => 'Sin elegir, la última de la galería.'],
    ];

    public function __construct(private EventLogger $events) {}

    /** @return bool Whether a new daily challenge was actually created for this group. */
    public function generateFor(Group $group): bool
    {
        if ($group->members()->doesntExist()) {
            return false;
        }

        if ($group->challenges()->where('source', 'daily')->whereDate('created_at', today())->exists()) {
            return false;
        }

        $previousTitle = $group->challenges()->where('source', 'daily')->latest()->value('title');
        $candidates = $previousTitle
            ? array_values(array_filter(self::POOL, fn (array $entry) => $entry['title'] !== $previousTitle))
            : self::POOL;

        $pick = $candidates[array_rand($candidates)];
        $ownerId = $group->super_admin_id ?? $group->created_by;

        $challenge = Challenge::create([
            'group_id' => $group->id,
            'created_by' => $ownerId,
            'source' => 'daily',
            'title' => $pick['title'],
            'description' => $pick['description'],
            'karma_reward' => random_int(self::MIN_KARMA, self::MAX_KARMA),
        ]);

        $this->postToFeed($group, $ownerId, $challenge);

        $this->events->log('challenge.created', null, $group, [
            'challenge_id' => $challenge->id,
            'title' => $challenge->title,
            'karma_reward' => $challenge->karma_reward,
            'source' => 'daily',
        ]);

        return true;
    }

    /** Same convention as ChallengeController::postToFeed — a new challenge is announced in the feed. */
    private function postToFeed(Group $group, int $userId, Challenge $challenge): void
    {
        $post = Post::create([
            'group_id' => $group->id,
            'user_id' => $userId,
            'body' => "📅 Reto del día: {$challenge->title}",
        ]);

        $post->load('author:id,name,avatar_url')->loadCount('likes');

        try {
            broadcast(new PostPublished($post))->toOthers();
        } catch (\Throwable $exception) {
            report($exception);
        }
    }
}
