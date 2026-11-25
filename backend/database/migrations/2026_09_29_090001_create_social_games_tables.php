<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One shared engine powers both "Impostor" (Among Us style) and
        // "Lobo" (Werewolf) — same phases, same tally logic, just different
        // role names/flavor (see SocialGameEngine::config()).
        Schema::create('social_games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->enum('mode', ['impostor', 'werewolf']);
            $table->enum('status', ['lobby', 'night', 'day_discussion', 'day_vote', 'finished'])->default('lobby');
            $table->unsignedInteger('day_number')->default(0);
            $table->string('winner')->nullable();
            $table->foreignId('last_death_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('last_eliminated_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('last_eliminated_role')->nullable();
            $table->timestamps();
        });

        Schema::create('social_game_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role')->nullable();
            $table->boolean('alive')->default(true);
            $table->timestamps();

            $table->unique(['social_game_id', 'user_id']);
        });

        // Evil players' collective kill target for a given night — resolved
        // with the same majority-tally logic as a day vote.
        Schema::create('social_game_night_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_game_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('day_number');
            $table->foreignId('actor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('target_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['social_game_id', 'day_number', 'actor_id'], 'sg_night_actions_unique');
        });

        Schema::create('social_game_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_game_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('day_number');
            $table->foreignId('voter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('target_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['social_game_id', 'day_number', 'voter_id'], 'sg_votes_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_game_votes');
        Schema::dropIfExists('social_game_night_actions');
        Schema::dropIfExists('social_game_players');
        Schema::dropIfExists('social_games');
    }
};
