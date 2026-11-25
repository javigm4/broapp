<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('group_members', function (Blueprint $table) {
            $table->string('nickname')->nullable()->after('role');
            // Karma economy (Phase 9): earned via completed challenges, spent
            // opening sticker packs in the group album.
            $table->unsignedInteger('karma_points')->default(0)->after('nickname');
        });
    }

    public function down(): void
    {
        Schema::table('group_members', function (Blueprint $table) {
            $table->dropColumn(['nickname', 'karma_points']);
        });
    }
};
