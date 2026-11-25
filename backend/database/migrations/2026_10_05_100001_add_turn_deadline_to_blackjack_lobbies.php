<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blackjack_lobbies', function (Blueprint $table) {
            $table->timestamp('turn_deadline')->nullable()->after('active_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('blackjack_lobbies', function (Blueprint $table) {
            $table->dropColumn('turn_deadline');
        });
    }
};
