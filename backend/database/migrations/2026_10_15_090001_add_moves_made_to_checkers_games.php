<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checkers_games', function (Blueprint $table) {
            $table->unsignedInteger('moves_made')->default(0)->after('must_continue_from');
        });
    }

    public function down(): void
    {
        Schema::table('checkers_games', function (Blueprint $table) {
            $table->dropColumn('moves_made');
        });
    }
};
