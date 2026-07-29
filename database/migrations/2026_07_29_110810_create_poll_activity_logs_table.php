<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poll_activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('participant_id')->nullable()->constrained()->nullOnDelete();

            $table->string('event');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at');

            $table->index(['poll_id', 'created_at']);
            $table->index(['poll_id', 'event']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poll_activity_logs');
    }
};
