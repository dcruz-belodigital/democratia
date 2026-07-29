<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('polls', function (Blueprint $table): void {
            $table->id();

            // Unguessable public identifier used for every participant-facing URL.
            $table->string('public_id', 64)->unique();

            // A user who owns polls cannot be deleted while they still exist.
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();

            $table->string('title');
            $table->text('description')->nullable();
            $table->text('instructions')->nullable();

            $table->string('visibility');
            $table->string('status');
            $table->string('option_mode');
            $table->string('voting_method');

            $table->unsignedSmallInteger('approval_selection_limit')->nullable();
            $table->unsignedInteger('max_participants')->nullable();

            $table->string('timezone');

            $table->timestamp('options_open_at');
            $table->timestamp('options_close_at');
            $table->timestamp('voting_open_at');
            $table->timestamp('voting_close_at');

            $table->boolean('publish_results_automatically')->default(true);
            $table->boolean('allow_ballot_edits')->default(true);
            $table->boolean('allow_participant_option_edits')->default(true);
            $table->boolean('show_option_submitter_names')->default(true);
            $table->boolean('anonymous_results')->default(true);

            $table->timestamp('published_at')->nullable();
            $table->timestamp('results_published_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            // Guards against duplicate lifecycle notifications when the
            // scheduler runs repeatedly. See docs/architecture.md.
            $table->timestamp('voting_opened_notified_at')->nullable();
            $table->timestamp('voting_closing_soon_notified_at')->nullable();
            $table->timestamp('results_published_notified_at')->nullable();

            $table->timestamps();

            $table->index('owner_id');
            $table->index(['status', 'voting_open_at']);
            $table->index(['status', 'voting_close_at']);
            $table->index(['status', 'options_close_at']);
            $table->index(['status', 'results_published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('polls');
    }
};
