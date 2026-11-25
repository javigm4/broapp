<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blackjack_games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('bet');
            // The shuffled deck and both hands live here, server-side only —
            // the client never sees or controls them directly, so a hand
            // wagering real karma can't be won by editing client JS.
            $table->json('deck');
            $table->json('player_cards');
            $table->json('dealer_cards');
            $table->enum('status', ['player_turn', 'finished'])->default('player_turn');
            $table->enum('outcome', ['win', 'lose', 'push', 'blackjack'])->nullable();
            $table->integer('payout')->nullable();
            $table->timestamps();

            $table->index(['group_id', 'user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blackjack_games');
    }
};
