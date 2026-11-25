<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Replaces the shared-dealer-hand table with a much simpler turn queue: the
 * "active" player just plays their own hand exactly like solo (through the
 * existing blackjack_games flow) while anyone else who joined the room
 * waits their turn, promoted automatically once the active hand finishes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('blackjack_seats');

        Schema::table('blackjack_lobbies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('turn_user_id');
            $table->dropColumn(['status', 'round_starts_at', 'deck', 'dealer_cards']);
            $table->foreignId('active_user_id')->nullable()->after('group_id')->constrained('users')->nullOnDelete();
        });

        Schema::create('blackjack_queue_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lobby_id')->constrained('blackjack_lobbies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['lobby_id', 'user_id'], 'bj_queue_lobby_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blackjack_queue_entries');

        Schema::table('blackjack_lobbies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('active_user_id');
            $table->enum('status', ['waiting', 'countdown', 'playing'])->default('waiting');
            $table->timestamp('round_starts_at')->nullable();
            $table->json('deck')->nullable();
            $table->json('dealer_cards')->nullable();
            $table->foreignId('turn_user_id')->nullable()->constrained('users')->nullOnDelete();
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
};
