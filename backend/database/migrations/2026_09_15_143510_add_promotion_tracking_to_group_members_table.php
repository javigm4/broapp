<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('group_members', function (Blueprint $table) {
            // Who made this member an admin, and when — used to pick a successor
            // ("the first admin they designated") when the supreme admin leaves.
            $table->foreignId('promoted_by')->nullable()->after('role')->constrained('users')->nullOnDelete();
            $table->timestamp('promoted_at')->nullable()->after('promoted_by');
        });

        // Best-effort backfill for already-seeded admins: treat their join date
        // as their promotion date so succession ordering has something to sort by.
        DB::table('group_members')->where('role', 'admin')->update([
            'promoted_at' => DB::raw('joined_at'),
        ]);
    }

    public function down(): void
    {
        Schema::table('group_members', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promoted_by');
            $table->dropColumn('promoted_at');
        });
    }
};
