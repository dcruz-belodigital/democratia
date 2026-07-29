<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ballots', function (Blueprint $table): void {
            $table->id();

            // poll_id is duplicated from the participant deliberately: it backs
            // the unique constraint below and lets results aggregate without a
            // join. Both columns are written once and never updated.
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();

            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->unique(['poll_id', 'participant_id']);
            $table->unique('participant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ballots');
    }
};
