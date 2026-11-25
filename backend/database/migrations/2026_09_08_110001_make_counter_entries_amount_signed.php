<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('counter_entries', function (Blueprint $table) {
            $table->integer('amount')->default(1)->change();
        });
    }

    public function down(): void
    {
        Schema::table('counter_entries', function (Blueprint $table) {
            $table->unsignedInteger('amount')->default(1)->change();
        });
    }
};
