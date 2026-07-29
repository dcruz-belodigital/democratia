<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poll_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();

            // The submitter is remembered for attribution, but options survive
            // account or participant removal so ballots stay meaningful.
            $table->foreignId('submitted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('participant_id')->nullable()->constrained()->nullOnDelete();

            $table->string('submitted_by_name');
            $table->string('subject');

            // Case and whitespace folded form of the subject, used to detect
            // duplicate submissions within a poll.
            $table->string('normalized_subject');

            $table->text('description');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['poll_id', 'position']);
            $table->index(['poll_id', 'normalized_subject']);
            $table->index(['poll_id', 'participant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poll_options');
    }
};
