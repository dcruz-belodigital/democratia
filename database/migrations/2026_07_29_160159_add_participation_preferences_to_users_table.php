<?php

declare(strict_types=1);

use App\Enums\CollectionViewMode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The account already carries `locale` and `theme`, so the three preferences
 * added here join the same flat, queryable set rather than a serialised blob.
 *
 * `show_in_rankings` defaults to true for new and existing accounts alike. That
 * is deliberate and disclosed on the rankings page itself: the leaderboard shows
 * a display name and a total only — never an address — and every account can opt
 * out from its own settings at any time.
 *
 * `points_balance` caches the ledger and is never the source of truth. It can be
 * recomputed at any time with `php artisan points:rebuild-balances`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('poll_view_mode')->default(CollectionViewMode::Card->value)->after('theme');
            $table->boolean('show_in_rankings')->default(true)->after('poll_view_mode');
            $table->integer('points_balance')->default(0)->after('show_in_rankings');

            // Backs the public leaderboard: listed accounts, highest total first.
            $table->index(['show_in_rankings', 'points_balance']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['show_in_rankings', 'points_balance']);
            $table->dropColumn(['poll_view_mode', 'show_in_rankings', 'points_balance']);
        });
    }
};
