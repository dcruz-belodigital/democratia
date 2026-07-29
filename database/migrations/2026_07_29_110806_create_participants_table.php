<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();

            // Exactly one of these identifies a participant. A user who has
            // participated cannot be deleted, preserving ballot attribution.
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('guest_token_hash', 64)->nullable();

            $table->string('display_name');
            $table->timestamp('first_seen_at');
            $table->timestamps();

            // NULLs compare as distinct in unique indexes on SQLite, MySQL and
            // PostgreSQL alike, so many guests may share a poll while any one
            // user or guest token maps to a single participant record.
            $table->unique(['poll_id', 'user_id']);
            $table->unique(['poll_id', 'guest_token_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
