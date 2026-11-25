<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Unlike the social-deduction games, several checkers games can run
        // at once in the same group (different pairs playing separately) —
        // so this is per-pair, not per-group like SocialGame.
        Schema::create('checkers_games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('player1_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('player2_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['searching', 'active', 'finished'])->default('searching');
            $table->json('board');
            $table->foreignId('turn')->nullable()->constrained('users')->nullOnDelete();
            // {row, col} of a piece that must keep capturing this same turn
            // (multi-jump chain) — null once the turn is free to move any piece.
            $table->json('must_continue_from')->nullable();
            $table->foreignId('winner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['group_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkers_games');
    }
};
