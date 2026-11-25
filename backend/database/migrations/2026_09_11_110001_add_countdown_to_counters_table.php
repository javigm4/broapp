<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('counters', function (Blueprint $table) {
            // Presence of target_at makes this a countdown counter instead of a
            // running tally. finished_notified_at stops the "time's up" alert
            // (fired lazily on read — see CounterController) from repeating.
            $table->timestamp('target_at')->nullable()->after('type');
            $table->timestamp('finished_notified_at')->nullable()->after('target_at');
        });
    }

    public function down(): void
    {
        Schema::table('counters', function (Blueprint $table) {
            $table->dropColumn(['target_at', 'finished_notified_at']);
        });
    }
};
