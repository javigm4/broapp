<?php

namespace Database\Seeders;

use App\Models\Counter;
use App\Models\Group;
use App\Models\GroupInvite;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $devUser = User::firstOrCreate(
            ['email' => 'dev@broapp.test'],
            [
                'name' => 'Dev Test',
                'password' => 'password123',
                'birthdate' => now()->subYears(25),
            ]
        );

        $friendNames = [
            ['name' => 'Diego', 'email' => 'diego@broapp.test'],
            ['name' => 'Marta', 'email' => 'marta@broapp.test'],
            ['name' => 'Alex', 'email' => 'alex@broapp.test'],
            ['name' => 'Sara', 'email' => 'sara@broapp.test'],
        ];

        $friends = collect($friendNames)->map(fn ($f) => User::firstOrCreate(
            ['email' => $f['email']],
            [
                'name' => $f['name'],
                'password' => 'password123',
                'birthdate' => now()->subYears(rand(19, 35)),
            ]
        ));

        $group = Group::firstOrCreate(
            ['name' => 'Los de siempre', 'created_by' => $devUser->id],
            ['description' => 'El grupo de toda la vida, para probar la app']
        );

        $this->addMember($group, $devUser, 'admin');
        foreach ($friends as $i => $friend) {
            // one co-admin, the rest regular members
            $this->addMember($group, $friend, $i === 0 ? 'admin' : 'member');
        }

        $this->ensureInvite($group, $devUser);
        $this->seedCountersAndFeed($group, $devUser, $friends);

        // a second, smaller group so "Mis grupos" shows more than one entry
        $group2 = Group::firstOrCreate(
            ['name' => 'Viaje Interrail', 'created_by' => $devUser->id],
            ['description' => 'Planazo del verano que viene']
        );
        $this->addMember($group2, $devUser, 'admin');
        $this->addMember($group2, $friends[0], 'member');
        $this->ensureInvite($group2, $devUser);
        $this->seedTripContent($group2, $devUser, $friends[0]);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, User>  $friends
     */
    private function seedCountersAndFeed(Group $group, User $devUser, \Illuminate\Support\Collection $friends): void
    {
        $groupCounter = Counter::firstOrCreate(
            ['group_id' => $group->id, 'name' => 'Cervezas del grupo'],
            ['created_by' => $devUser->id, 'type' => 'group']
        );
        if ($groupCounter->entries()->count() === 0) {
            foreach (range(0, 4) as $i) {
                $groupCounter->entries()->create([
                    'user_id' => $i % 2 === 0 ? $devUser->id : $friends[0]->id,
                    'amount' => rand(1, 3),
                    'created_at' => now()->subDays(4 - $i),
                    'updated_at' => now()->subDays(4 - $i),
                ]);
            }
        }

        $individualCounter = Counter::firstOrCreate(
            ['group_id' => $group->id, 'name' => 'Multas de Diego', 'subject_user_id' => $friends[0]->id],
            ['created_by' => $devUser->id, 'type' => 'individual']
        );
        if ($individualCounter->entries()->count() === 0) {
            $individualCounter->entries()->create([
                'user_id' => $devUser->id,
                'amount' => 1,
                'note' => 'Llegar tarde otra vez',
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ]);
        }

        if (Post::where('group_id', $group->id)->count() === 0) {
            $post = Post::create([
                'group_id' => $group->id,
                'user_id' => $devUser->id,
                'body' => 'Bienvenidos al grupo, aquí va el primer post de prueba.',
            ]);
            $post->comments()->create([
                'user_id' => $friends[0]->id,
                'body' => 'Por fin, llevábamos días esperando esto.',
            ]);
            $post->likes()->create(['user_id' => $friends[0]->id]);
            $post->likes()->create(['user_id' => $friends[1]->id]);
        }
    }

    private function seedTripContent(Group $group, User $devUser, User $friend): void
    {
        $budgetCounter = Counter::firstOrCreate(
            ['group_id' => $group->id, 'name' => 'Botellas de crema solar'],
            ['created_by' => $devUser->id, 'type' => 'group']
        );
        if ($budgetCounter->entries()->count() === 0) {
            $budgetCounter->entries()->create([
                'user_id' => $devUser->id,
                'amount' => 2,
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDays(2),
            ]);
            $budgetCounter->entries()->create([
                'user_id' => $friend->id,
                'amount' => 1,
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ]);
        }

        $lostThingsCounter = Counter::firstOrCreate(
            ['group_id' => $group->id, 'name' => 'Cosas perdidas de Diego', 'subject_user_id' => $friend->id],
            ['created_by' => $devUser->id, 'type' => 'individual']
        );
        if ($lostThingsCounter->entries()->count() === 0) {
            $lostThingsCounter->entries()->create([
                'user_id' => $devUser->id,
                'amount' => 1,
                'note' => 'El pasaporte, otra vez',
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ]);
        }

        if (Post::where('group_id', $group->id)->count() === 0) {
            $post = Post::create([
                'group_id' => $group->id,
                'user_id' => $devUser->id,
                'body' => '¡Billetes reservados! Interrail confirmado para julio 🚆',
            ]);
            $post->comments()->create([
                'user_id' => $friend->id,
                'body' => 'Ya era hora, llevo meses esperando esto.',
            ]);
            $post->likes()->create(['user_id' => $friend->id]);
        }
    }

    private function addMember(Group $group, User $user, string $role): void
    {
        if (! $group->members()->where('user_id', $user->id)->exists()) {
            $group->members()->attach($user->id, ['role' => $role, 'joined_at' => now()]);
        }
    }

    private function ensureInvite(Group $group, User $creator): void
    {
        if (! $group->invite()->exists()) {
            $group->invite()->create([
                'code' => GroupInvite::makeUnique(),
                'created_by' => $creator->id,
            ]);
        }
    }
}
