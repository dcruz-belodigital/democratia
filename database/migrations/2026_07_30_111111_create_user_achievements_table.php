<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per account per achievement, holding progress towards it and — once
 * reached — when it was unlocked.
 *
 * The row exists as soon as there is progress to record, so `unlocked_at` being null
 * is the difference between "working towards it" and "has it". That is what lets the
 * page show a progress bar without a second table.
 *
 * `achievement_key` is a string rather than a foreign key because achievements are
 * defined in code, not in a table — see App\Achievements\AchievementRegistry for why.
 * The unique index on (user, key) is the constraint that makes unlocking idempotent
 * however requests race.
 *
 * `point_transaction_id` links the unlock to the ledger entry that paid for it, so an
 * award can always be traced in both directions. Nullable because progress is
 * recorded before there is anything to pay for.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_achievements', function (Blueprint $table): void {
            $table->id();

            // An account holding achievements cannot be deleted out from under them.
            $table->foreignId('user_id')->constrained()->restrictOnDelete();

            $table->string('achievement_key');

            $table->unsignedInteger('progress')->default(0);

            // The target as it stood when the row was written. Kept so a later change
            // to a threshold cannot retroactively un-earn somebody's achievement.
            $table->unsignedInteger('target')->default(1);

            $table->timestamp('unlocked_at')->nullable();

            $table->foreignId('point_transaction_id')->nullable()
                ->constrained('point_transactions')->nullOnDelete();

            $table->json('metadata')->nullable();

            $table->timestamps();

            // One row per account per achievement: this is what makes both progress
            // and unlocking idempotent.
            $table->unique(['user_id', 'achievement_key']);

            // The achievements page reads every row for one account.
            $table->index(['user_id', 'unlocked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_achievements');
    }
};
