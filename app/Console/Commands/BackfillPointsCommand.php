<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Points\AwardOptionAcceptedPoints;
use App\Actions\Points\AwardPollCompletionPoints;
use App\Actions\Points\AwardPollPublishedPoints;
use App\Actions\Points\AwardProfileCompletionPoints;
use App\Actions\Points\AwardWinningOptionPoints;
use App\Enums\PollStatus;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Awards points for activity that happened before the points system existed.
 *
 * Whether to run this is a product decision, not a technical one, which is why it
 * is a command rather than a migration. Two defensible choices exist:
 *
 *   - Run it. Long-standing members start with a total reflecting what they did,
 *     and the leaderboard is meaningful on the first day.
 *   - Do not run it. Everybody starts at zero and the leaderboard measures only
 *     what happened after launch.
 *
 * The one thing not to do is credit part of the history and leave the rest, which
 * produces totals nobody can explain. docs/architecture.md records the decision
 * taken for this installation.
 *
 * Idempotent by construction: it calls the same awarders the live listeners call,
 * and each is keyed on its rule and subject. Running it twice — or running it after
 * the listeners have already credited recent activity — changes nothing.
 *
 * `--dry-run` writes nothing. It runs the awarders for real inside a transaction it
 * then rolls back, so the numbers it reports are what a real run would do rather
 * than a guess at it: every condition and every daily cap is genuinely evaluated.
 */
class BackfillPointsCommand extends Command
{
    protected $signature = 'points:backfill
        {--dry-run : Report what would be awarded without writing anything}
        {--chunk=100 : How many polls to load per batch}';

    protected $description = 'Award points for profile completion and historical poll activity';

    public function handle(
        AwardProfileCompletionPoints $profiles,
        AwardPollPublishedPoints $published,
        AwardOptionAcceptedPoints $options,
        AwardPollCompletionPoints $completion,
        AwardWinningOptionPoints $winners,
    ): int {
        $dryRun = (bool) $this->option('dry-run');

        if ($dryRun) {
            DB::beginTransaction();
        }

        try {
            $awarded = $this->award($profiles, $published, $options, $completion, $winners);
        } finally {
            if ($dryRun) {
                DB::rollBack();
            }
        }

        $this->table(
            ['Rule', 'Awards'],
            [
                ['Profile completed', $awarded['profiles']],
                ['Poll published', $awarded['polls_published']],
                ['Option accepted', $awarded['options']],
                ['Poll completed', $awarded['polls_completed']],
            ],
        );

        $this->components->info($dryRun
            ? 'Dry run: nothing was written.'
            : 'Backfill complete. Run points:rebuild-balances to verify the cached balances.');

        return self::SUCCESS;
    }

    /**
     * @return array{profiles: int, polls_published: int, options: int, polls_completed: int}
     */
    private function award(
        AwardProfileCompletionPoints $profiles,
        AwardPollPublishedPoints $published,
        AwardOptionAcceptedPoints $options,
        AwardPollCompletionPoints $completion,
        AwardWinningOptionPoints $winners,
    ): array {
        $awarded = ['profiles' => 0, 'polls_published' => 0, 'options' => 0, 'polls_completed' => 0];

        User::query()->orderBy('id')->chunkById(500, function ($users) use ($profiles, &$awarded): void {
            foreach ($users as $user) {
                if ($profiles->handle($user) !== null) {
                    $awarded['profiles']++;
                }
            }
        });

        // Archived polls are included. This command restates the ledger from what
        // happened, and a poll being archived does not unmake the points it earned —
        // every award it writes is idempotent, so a poll already credited is skipped.
        Poll::withTrashed()
            ->whereNotIn('status', [PollStatus::Draft->value, PollStatus::Cancelled->value])
            ->with('owner')
            ->orderBy('id')
            ->chunkById(max(1, (int) $this->option('chunk')), function ($polls) use (
                $published,
                $options,
                $completion,
                $winners,
                &$awarded,
            ): void {
                foreach ($polls as $poll) {
                    $poll->ensureApprovedOptionsCount();

                    if ($published->handle($poll) !== null) {
                        $awarded['polls_published']++;
                    }

                    // An option only becomes "accepted" when voting opens, so a
                    // poll still collecting them has nothing to credit yet.
                    if ($poll->status !== PollStatus::CollectingOptions) {
                        $awarded['options'] += $options->handleForPoll($poll);
                    }

                    if ($completion->qualifies($poll)) {
                        $completion->handle($poll);
                        $awarded['polls_completed']++;
                    }

                    if ($poll->hasPublishedResults()) {
                        $winners->handle($poll);
                    }
                }
            });

        return $awarded;
    }
}
