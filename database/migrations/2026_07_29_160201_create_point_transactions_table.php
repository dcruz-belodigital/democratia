<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The points ledger. This table is the source of truth for every balance; the
 * `users.points_balance` column is a cache derived from it.
 *
 * Two properties make the ledger safe to build on:
 *
 *  - `idempotency_key` is unique. Every rule composes its key from the rule and
 *    the thing being rewarded, so a replayed event, a retried queue job or a
 *    repeated scheduler run inserts nothing the second time. The uniqueness is
 *    enforced by the database, not by a prior SELECT, so concurrent awards race
 *    into a constraint violation rather than a double credit.
 *
 *  - Rows are append-only. An award that stops being valid is undone by writing
 *    a second row with the negated amount and `reversal_of_id` pointing at the
 *    original, so the history of a balance is always reconstructible.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('point_transactions', function (Blueprint $table): void {
            $table->id();

            // A user who holds ledger rows cannot be deleted out from under them.
            $table->foreignId('user_id')->constrained()->restrictOnDelete();

            $table->string('rule');

            // Signed: awards are positive, reversals negative.
            $table->integer('points');

            // The poll, option or ballot the award is about. Nullable because
            // some rules (a completed profile) are about the account itself.
            $table->nullableMorphs('subject');

            $table->string('idempotency_key')->unique();

            $table->json('metadata')->nullable();

            $table->foreignId('reversal_of_id')->nullable()->constrained('point_transactions')->nullOnDelete();

            $table->timestamps();

            // Balance rebuilds and the period-filtered leaderboard.
            $table->index(['user_id', 'created_at']);

            // Daily caps: "points awarded to this user for this rule today".
            $table->index(['user_id', 'rule', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('point_transactions');
    }
};
