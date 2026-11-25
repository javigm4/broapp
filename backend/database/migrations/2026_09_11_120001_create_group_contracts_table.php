<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('updated_by')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        // Per-member record of the newest contract version they've read and
        // accepted — absent or stale (< contract.version) means the app must
        // prompt them again before they can use the group.
        Schema::create('group_contract_acceptances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->timestamp('accepted_at');
            $table->timestamps();

            $table->unique(['group_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_contract_acceptances');
        Schema::dropIfExists('group_contracts');
    }
};
