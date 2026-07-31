<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per claimed daily reward. Immutable audit records: nothing updates or
 * deletes a claim, and the streak can always be recomputed from them.
 *
 * `claim_date` is a **local calendar date**, not a timestamp — the date in the
 * account's own timezone at the moment of claiming. That is what "once per day" means
 * here, and storing it as a date is what lets the unique index enforce it. A rolling
 * 24-hour window would have been simpler to store and wrong: somebody claiming at
 * 23:00 would be locked out until 23:00 the next day.
 *
 * `claimed_at` keeps the exact instant in UTC alongside it, so the audit trail is not
 * reduced to a date.
 *
 * The unique index on (user, claim_date) is the real defence against a double claim.
 * Buttons get double-clicked and requests get replayed; the constraint is what makes
 * the second one impossible rather than merely unlikely.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_reward_claims', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('user_id')->constrained()->restrictOnDelete();

            $table->date('claim_date');

            // Where this claim fell in the streak, and where that put it in the
            // repeating 30-day reward cycle. Both are snapshots: recalculating them
            // later must never change what somebody was actually paid.
            $table->unsignedInteger('streak_day');
            $table->unsignedSmallInteger('cycle_day');
            $table->unsignedSmallInteger('points');

            $table->foreignId('point_transaction_id')->nullable()
                ->constrained('point_transactions')->nullOnDelete();

            $table->timestamp('claimed_at');
            $table->timestamps();

            // One claim per account per local day.
            $table->unique(['user_id', 'claim_date']);

            // Reading the most recent claim, which is how the streak is continued.
            $table->index(['user_id', 'claim_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_reward_claims');
    }
};
