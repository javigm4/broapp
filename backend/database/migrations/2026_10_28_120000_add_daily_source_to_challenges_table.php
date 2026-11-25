<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One more allowed value for DailyChallengeGenerator's no-AI daily dare.
        Schema::table('challenges', function (Blueprint $table) {
            $table->enum('source', ['manual', 'ai', 'daily'])->default('manual')->change();
        });
    }

    public function down(): void
    {
        DB::table('challenges')->where('source', 'daily')->update(['source' => 'manual']);

        Schema::table('challenges', function (Blueprint $table) {
            $table->enum('source', ['manual', 'ai'])->default('manual')->change();
        });
    }
};
