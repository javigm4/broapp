<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->foreignId('super_admin_id')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
        });

        // The "supreme admin" starts out as whoever created the group — it only
        // moves on from there via GroupMemberController's succession logic.
        DB::table('groups')->whereNull('super_admin_id')->update([
            'super_admin_id' => DB::raw('created_by'),
        ]);
    }

    public function down(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('super_admin_id');
        });
    }
};
