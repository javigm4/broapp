<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flashes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('image_url');
            $table->string('caption', 280)->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['group_id', 'expires_at']);
        });

        Schema::create('flash_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flash_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('viewed_at');

            $table->unique(['flash_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flash_views');
        Schema::dropIfExists('flashes');
    }
};
