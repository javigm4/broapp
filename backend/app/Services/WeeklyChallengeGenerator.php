<?php

namespace App\Services;

use App\Events\PostPublished;
use App\Models\Challenge;
use App\Models\Group;
use App\Models\Post;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Every Monday (see routes/console.php), asks Gemini for one group-wide
 * challenge plus one personal challenge per member, based on the group's
 * own recent activity — then creates them as ordinary Challenge rows
 * (source='ai') so the rest of the app (feed post, "Retos" screen, karma on
 * completion) treats them exactly like an admin-created one.
 */
class WeeklyChallengeGenerator
{
    private const MIN_KARMA = 3;
    private const MAX_KARMA = 10;

    public function __construct(private GeminiClient $gemini, private EventLogger $events) {}

    /** @return int How many challenges were actually created for this group. */
    public function generateFor(Group $group): int
    {
        $members = $group->members()->get(['users.id', 'users.name'])->map(fn ($member) => [
            'id' => $member->id,
            'label' => $member->pivot->nickname ?: $member->name,
        ]);

        if ($members->isEmpty()) {
            return 0;
        }

        $result = $this->gemini->generateJson($this->buildPrompt($group, $members));

        if (! $result) {
            return 0;
        }

        $created = 0;

        if ($groupChallenge = $this->extractChallenge($result['group_challenge'] ?? null)) {
            $this->createChallenge($group, null, $groupChallenge);
            $created++;
        }

        foreach ((array) ($result['member_challenges'] ?? []) as $entry) {
            $memberChallenge = is_array($entry) ? $this->extractChallenge($entry) : null;
            if (! $memberChallenge) {
                continue;
            }

            $label = Str::lower(trim((string) ($entry['member'] ?? '')));
            $match = $members->first(fn (array $m) => Str::lower($m['label']) === $label);

            if (! $match) {
                continue;
            }

            $this->createChallenge($group, $match['id'], $memberChallenge);
            $created++;
        }

        return $created;
    }

    /** @return array{title:string,description:?string,karma_reward:int}|null */
    private function extractChallenge(mixed $data): ?array
    {
        if (! is_array($data)) {
            return null;
        }

        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            return null;
        }

        $karma = max(self::MIN_KARMA, min(self::MAX_KARMA, (int) ($data['karma_reward'] ?? 5)));
        $description = trim((string) ($data['description'] ?? ''));

        return [
            'title' => Str::limit($title, 250, ''),
            'description' => $description !== '' ? Str::limit($description, 500) : null,
            'karma_reward' => $karma,
        ];
    }

    private function createChallenge(Group $group, ?int $targetUserId, array $data): void
    {
        $ownerId = $group->super_admin_id ?? $group->created_by;

        $challenge = Challenge::create([
            'group_id' => $group->id,
            'created_by' => $ownerId,
            'source' => 'ai',
            'title' => $data['title'],
            'description' => $data['description'],
            'karma_reward' => $data['karma_reward'],
            'target_user_id' => $targetUserId,
        ]);

        $this->postToFeed($group, $ownerId, $challenge);

        $this->events->log('challenge.created', null, $group, [
            'challenge_id' => $challenge->id,
            'title' => $challenge->title,
            'karma_reward' => $challenge->karma_reward,
            'source' => 'ai',
        ]);
    }

    /** Same convention as ChallengeController::postToFeed — a new challenge is announced in the feed. */
    private function postToFeed(Group $group, int $userId, Challenge $challenge): void
    {
        $body = $challenge->target_user_id
            ? "🤖 Reto IA de la semana para {$challenge->target?->name}: {$challenge->title}"
            : "🤖 Reto IA de la semana: {$challenge->title}";

        $post = Post::create([
            'group_id' => $group->id,
            'user_id' => $userId,
            'body' => $body,
        ]);

        $post->load('author:id,name,avatar_url')->loadCount('likes');

        try {
            broadcast(new PostPublished($post))->toOthers();
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    private function buildPrompt(Group $group, Collection $members): string
    {
        $recentPosts = $group->posts()
            ->where('is_anonymous', false)
            ->where('created_at', '>=', now()->subDays(7))
            ->whereNotNull('body')
            ->latest()
            ->limit(15)
            ->pluck('body')
            ->map(fn (string $body) => Str::limit(strip_tags($body), 140))
            ->implode("\n- ");

        $counterNames = $group->counters()->pluck('name')->implode(', ') ?: 'ninguno todavía';
        $memberLabels = $members->pluck('label')->implode(', ');

        $context = trim(
            "Grupo de amigos: \"{$group->name}\".\n".
            "Miembros: {$memberLabels}.\n".
            "Contadores que llevan: {$counterNames}.\n".
            "Publicaciones recientes del grupo (últimos 7 días, tono informal):\n- {$recentPosts}"
        );

        return <<<PROMPT
Eres el generador de retos semanales de BroApp, una app privada para grupos de amigos. Tu tono es divertido, cercano y en español de España, nunca ofensivo ni humillante con nadie.

Contexto del grupo:
{$context}

Genera EXCLUSIVAMENTE un JSON (nada de texto fuera del JSON) con esta forma exacta:
{"group_challenge": {"title": "...", "description": "...", "karma_reward": 5}, "member_challenges": [{"member": "...", "title": "...", "description": "...", "karma_reward": 5}]}

Reglas:
- "group_challenge" es un reto para hacer TODOS juntos esta semana.
- "member_challenges" debe tener EXACTAMENTE un reto por cada persona de "Miembros", usando su nombre tal cual aparece ahí en el campo "member".
- "karma_reward" siempre un entero entre 3 y 10.
- Retos ligeros y divertidos, realizables en una semana normal — nunca peligrosos, ilegales, humillantes ni que expongan información privada de nadie.
- No repitas literalmente nada de las publicaciones recientes ni cites detalles privados o sensibles; úsalas solo para pillar la vibra del grupo.
- "description" es una frase corta (máximo 200 caracteres) explicando el reto.
PROMPT;
    }
}
