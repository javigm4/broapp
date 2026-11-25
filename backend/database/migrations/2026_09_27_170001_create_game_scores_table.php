<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('game');
            $table->unsignedInteger('level');
            $table->timestamps();

            // A level's karma is claimable exactly once per user/game — replaying
            // the same "I reached level 3" request never pays out twice.
            $table->unique(['group_id', 'user_id', 'game', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_scores');
    }
};
