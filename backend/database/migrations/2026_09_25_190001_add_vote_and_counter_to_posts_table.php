<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->foreignId('vote_id')->nullable()->after('parent_post_id')->constrained()->nullOnDelete();
            $table->foreignId('counter_id')->nullable()->after('vote_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vote_id');
            $table->dropConstrainedForeignId('counter_id');
        });
    }
};
