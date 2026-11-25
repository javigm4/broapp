<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proximity_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_low_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_high_id')->constrained('users')->cascadeOnDelete();
            // Closest band an already-notified pair is currently in: null (>300m,
            // or unknown), '300', or '100'. Only a move to a *closer* band fires a
            // new alert — this is what stops every 20s ping from re-notifying.
            $table->string('band')->nullable();
            $table->timestamps();

            $table->unique(['group_id', 'user_low_id', 'user_high_id'], 'proximity_states_pair_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proximity_states');
    }
};
