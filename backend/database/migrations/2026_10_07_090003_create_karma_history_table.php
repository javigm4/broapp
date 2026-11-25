<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karma_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('period', 7); // 'YYYY-MM'
            $table->unsignedInteger('karma_points');
            $table->unsignedInteger('rank');
            $table->timestamps();

            $table->index(['group_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('karma_history');
    }
};
