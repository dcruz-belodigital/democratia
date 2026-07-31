<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\NotificationCategory;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Deletes old notifications, under a policy worth stating plainly.
 *
 * Three rules, each with a reason:
 *
 *  - **Read notifications are kept for 180 days.** Long enough to look back over a
 *    season's activity, short enough that the table does not grow without limit.
 *
 *  - **Unread notifications are never deleted by age.** Deleting something somebody has
 *    not seen would silently lose it. If a notification is still unread after a year,
 *    that is a person who has not been back — and it should be waiting when they are.
 *
 *  - **Achievement unlocks are kept for the life of the account.** They are a record of
 *    something earned, not a transient alert.
 */
class PruneNotificationsCommand extends Command
{
    protected $signature = 'notifications:prune
        {--days=180 : Delete read notifications older than this many days}
        {--dry-run : Report what would be deleted without writing anything}';

    protected $description = 'Delete read notifications past the retention window';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = CarbonImmutable::now()->subDays($days);

        $query = DatabaseNotification::query()
            // Read only: an unread notification is never pruned by age.
            ->whereNotNull('read_at')
            ->where('created_at', '<', $cutoff)
            // Achievements are permanent.
            ->whereJsonDoesntContain('data->category', NotificationCategory::Achievement->value);

        $count = $query->count();

        if ($count === 0) {
            $this->components->info('Nothing to prune.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->components->info("{$count} notification(s) would be deleted.");

            return self::SUCCESS;
        }

        $query->delete();

        $this->components->info("{$count} notification(s) deleted.");

        return self::SUCCESS;
    }
}
