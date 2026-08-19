<?php

declare(strict_types=1);

use App\Enums\PollOptionStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether an option counts, for polls whose owner asked to review what
 * participants suggest before it reaches anybody else.
 *
 * The column defaults to `approved`, which is what makes this change invisible to
 * every poll that existed before it and to every poll that never turns moderation
 * on: an option with no review is a valid option, exactly as it was.
 *
 * A rejected or never-reviewed option is never deleted. It keeps its row, its
 * attribution and its place in the poll's history — the owner asked for it to be
 * left out of the vote, not erased from the record.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('poll_options', function (Blueprint $table): void {
            $table->string('status')->default(PollOptionStatus::Approved->value)->after('description');

            $table->timestamp('reviewed_at')->nullable()->after('status');

            // The reviewer may leave the platform; the decision they made stands.
            $table->foreignId('reviewed_by_user_id')->nullable()->after('reviewed_at')
                ->constrained('users')->nullOnDelete();

            $table->string('rejection_reason', 500)->nullable()->after('reviewed_by_user_id');

            // Every list of a poll's options now filters on status.
            $table->index(['poll_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('poll_options', function (Blueprint $table): void {
            $table->dropIndex(['poll_id', 'status']);
            $table->dropConstrainedForeignId('reviewed_by_user_id');
            $table->dropColumn(['status', 'reviewed_at', 'rejection_reason']);
        });
    }
};
