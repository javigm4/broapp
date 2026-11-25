<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Karma no longer requires a NEW personal best — it pays out every
        // time a level/point threshold is crossed, every playthrough, so the
        // old "claim this level once ever" uniqueness no longer applies.
        //
        // The unique index being dropped is also what's backing the
        // group_id foreign key (group_id is its leftmost column, and no
        // other index on group_id alone exists) — add a plain index first
        // so MySQL has something else to hang that FK off before the
        // unique index disappears.
        Schema::table('game_scores', function (Blueprint $table) {
            $table->index('group_id');
        });

        Schema::table('game_scores', function (Blueprint $table) {
            $table->dropUnique(['group_id', 'user_id', 'game', 'level']);
        });
    }

    public function down(): void
    {
        Schema::table('game_scores', function (Blueprint $table) {
            $table->dropIndex(['group_id']);
        });

        Schema::table('game_scores', function (Blueprint $table) {
            $table->unique(['group_id', 'user_id', 'game', 'level']);
        });
    }
};
