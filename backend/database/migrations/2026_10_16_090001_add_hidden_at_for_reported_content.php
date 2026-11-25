<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A single report now hides the reported post/comment/flash immediately (not just a
 * notification admins might not see for a while) — this is the column that backs it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->timestamp('hidden_at')->nullable()->after('parent_post_id');
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->timestamp('hidden_at')->nullable()->after('body');
        });

        Schema::table('flashes', function (Blueprint $table) {
            $table->timestamp('hidden_at')->nullable()->after('caption');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('hidden_at');
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->dropColumn('hidden_at');
        });

        Schema::table('flashes', function (Blueprint $table) {
            $table->dropColumn('hidden_at');
        });
    }
};
