<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('challenges', function (Blueprint $table) {
            // Distinguishes challenges an admin created by hand from the ones
            // the weekly Gemini generator posts on its own (see
            // WeeklyChallengeGenerator) — lets the frontend show an AI badge.
            $table->enum('source', ['manual', 'ai'])->default('manual')->after('created_by');
        });
    }

    public function down(): void
    {
        Schema::table('challenges', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
