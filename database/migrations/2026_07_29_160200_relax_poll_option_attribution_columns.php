<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Two relaxations, both driven by the same change: an option is now submitted by
 * an authenticated account, and a description is optional.
 *
 * `submitted_by_name` is kept rather than dropped. New submissions leave it null
 * and attribution is read from `submitted_by_user_id`, but rows written before
 * this migration — including options submitted by public guests who never had an
 * account — hold a name that exists nowhere else. Dropping the column would
 * silently rewrite history, so PollOption::submitterName() prefers the linked
 * account and falls back to this snapshot. See docs/architecture.md.
 *
 * Existing empty-string descriptions are normalised to null in the same pass so
 * the "no description" case has exactly one representation afterwards.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('poll_options', function (Blueprint $table): void {
            $table->text('description')->nullable()->change();
            $table->string('submitted_by_name')->nullable()->change();
        });

        Schema::table('poll_options', function (Blueprint $table): void {
            // Backs the "options I submitted" lookups the points rules need.
            $table->index(['submitted_by_user_id', 'poll_id']);
        });

        DB::table('poll_options')->where('description', '')->update(['description' => null]);
    }

    /**
     * Reversible only while no row holds a null in either column, which is the
     * case for any database that has not accepted a submission since the change.
     */
    public function down(): void
    {
        DB::table('poll_options')->whereNull('description')->update(['description' => '']);
        DB::table('poll_options')->whereNull('submitted_by_name')->update(['submitted_by_name' => '']);

        Schema::table('poll_options', function (Blueprint $table): void {
            $table->dropIndex(['submitted_by_user_id', 'poll_id']);
        });

        Schema::table('poll_options', function (Blueprint $table): void {
            $table->text('description')->nullable(false)->change();
            $table->string('submitted_by_name')->nullable(false)->change();
        });
    }
};
