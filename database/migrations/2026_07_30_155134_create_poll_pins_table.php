<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which polls each account has pinned to the top of its collection.
 *
 * A pin is **per account, not per poll**. Two people looking at the same poll can
 * disagree about whether it matters, and nothing about a pin is visible to anybody else
 * — so this is a join table rather than a column on `polls`. A column would also have
 * meant one person's ordering preference living on a record they may not own.
 *
 * `pinned_at` is stored because it is the natural tiebreak between pins, and because
 * "when did I start caring about this" is worth keeping even though nothing reads it yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poll_pins', function (Blueprint $table): void {
            $table->id();

            /*
             * Both cascade. A deleted account's pins are meaningless, and a deleted
             * poll cannot be pinned — neither is data worth keeping, and neither
             * deletion should be blocked by a preference.
             */
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->timestamp('pinned_at');

            // One pin per account per poll. Pinning twice is the same pin, and the
            // database is what makes that true rather than a check in the action.
            $table->unique(['user_id', 'poll_id']);

            // The dashboard asks "which of these polls has this account pinned?" on
            // every page, always scoped to one account.
            $table->index(['user_id', 'pinned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poll_pins');
    }
};
