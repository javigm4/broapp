<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The shared pool of unique photos a group has unlocked — packs draw from this.
        Schema::create('album_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('image_url');
            $table->timestamps();
        });

        // Per-member collection: how many copies of each photo they own.
        Schema::create('album_cromos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('album_photo_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('count')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'album_photo_id']);
        });

        Schema::create('album_trades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('offered_photo_id')->constrained('album_photos')->cascadeOnDelete();
            $table->foreignId('requested_photo_id')->constrained('album_photos')->cascadeOnDelete();
            $table->enum('status', ['pending', 'accepted', 'declined', 'cancelled'])->default('pending');
            $table->timestamps();
        });

        // One completion timestamp per member per group — lets the pack-open
        // endpoint fire "album.completed" exactly once (see AlbumController).
        Schema::table('group_members', function (Blueprint $table) {
            $table->timestamp('album_completed_at')->nullable()->after('karma_points');
        });
    }

    public function down(): void
    {
        Schema::table('group_members', function (Blueprint $table) {
            $table->dropColumn('album_completed_at');
        });
        Schema::dropIfExists('album_trades');
        Schema::dropIfExists('album_cromos');
        Schema::dropIfExists('album_photos');
    }
};
