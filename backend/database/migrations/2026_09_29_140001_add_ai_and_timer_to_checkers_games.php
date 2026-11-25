<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checkers_games', function (Blueprint $table) {
            $table->boolean('vs_ai')->default(false)->after('player2_id');
            $table->timestamp('turn_deadline')->nullable()->after('turn');
        });
    }

    public function down(): void
    {
        Schema::table('checkers_games', function (Blueprint $table) {
            $table->dropColumn(['vs_ai', 'turn_deadline']);
        });
    }
};
