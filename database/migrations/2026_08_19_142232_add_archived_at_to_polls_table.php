<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The soft-delete column for polls, named for what it means to the people using
 * it rather than for the mechanism: an owner archives a poll, they do not delete
 * it. `Poll::DELETED_AT` points Laravel's SoftDeletes trait at this column, so the
 * framework's global scope and its `restore()` work unchanged while the schema
 * reads alongside `published_at`, `cancelled_at` and `results_published_at`.
 *
 * Indexed because it is now a predicate on every poll query on the platform.
 *
 * One consequence worth stating: `polls.public_id` stays unique across archived
 * rows. That is correct — a restored poll must keep working on its original link
 * — but it means the generator is choosing from a space that includes rows nobody
 * can see. Thirty-two random characters make that irrelevant in practice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('polls', function (Blueprint $table): void {
            $table->timestamp('archived_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('polls', function (Blueprint $table): void {
            $table->dropIndex(['archived_at']);
            $table->dropColumn('archived_at');
        });
    }
};
