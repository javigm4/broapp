<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blackjack_lobbies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['waiting', 'countdown', 'playing'])->default('waiting');
            $table->timestamp('round_starts_at')->nullable();
            $table->json('deck')->nullable();
            $table->json('dealer_cards')->nullable();
            $table->foreignId('turn_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('group_id');
        });

        Schema::create('blackjack_seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lobby_id')->constrained('blackjack_lobbies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('seat_order');
            $table->enum('status', ['seated', 'playing', 'awaiting_dealer', 'settled'])->default('seated');
            $table->unsignedInteger('bet')->nullable();
            $table->json('cards')->nullable();
            $table->enum('outcome', ['win', 'lose', 'push', 'blackjack'])->nullable();
            $table->integer('payout')->nullable();
            $table->timestamps();

            $table->unique(['lobby_id', 'user_id'], 'bj_seats_lobby_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blackjack_seats');
        Schema::dropIfExists('blackjack_lobbies');
    }
};
