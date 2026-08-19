<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Polls\ReconcilePollStatus;
use App\Enums\PollStatus;
use App\Models\Poll;
use App\Notifications\VotingClosingSoonNotification;
use App\Queries\Polls\PollAudience;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Persists due lifecycle transitions and sends the deadline reminders.
 *
 * Safety properties:
 *  - polls are processed in chunks, never loaded all at once;
 *  - every transition goes through the same action a web request uses, so the
 *    allowed-transition rules and audit trail apply identically;
 *  - transitions and notification claims are idempotent, so overlapping or
 *    repeated runs cannot double-process anything;
 *  - one failing poll is logged and skipped rather than aborting the batch.
 */
class AdvancePolls extends Command
{
    protected $signature = 'polls:advance
        {--chunk=100 : How many polls to load per batch}';

    protected $description = 'Apply due poll phase transitions, publish results and send deadline reminders';

    public function handle(ReconcilePollStatus $reconcile, PollAudience $audience): int
    {
        $now = CarbonImmutable::now();
        $chunk = max(1, (int) $this->option('chunk'));

        $transitioned = $this->advanceDuePolls($reconcile, $now, $chunk);
        $reminded = $this->sendClosingSoonReminders($audience, $now, $chunk);

        $this->components->info(sprintf(
            '%d poll(s) advanced, %d closing-soon reminder(s) sent.',
            $transitioned,
            $reminded,
        ));

        return self::SUCCESS;
    }

    private function advanceDuePolls(ReconcilePollStatus $reconcile, CarbonImmutable $now, int $chunk): int
    {
        $count = 0;

        Poll::query()
            ->possiblyDueForTransition($now)
            ->withApprovedOptionsCount()
            ->orderBy('id')
            ->chunkById($chunk, function ($polls) use ($reconcile, $now, &$count): void {
                foreach ($polls as $poll) {
                    $before = $poll->status;

                    try {
                        $reconcile->handle($poll, $now);
                    } catch (Throwable $exception) {
                        $this->reportFailure('advance', $poll, $exception);

                        continue;
                    }

                    if ($poll->status !== $before) {
                        $count++;
                    }
                }
            });

        return $count;
    }

    private function sendClosingSoonReminders(PollAudience $audience, CarbonImmutable $now, int $chunk): int
    {
        $window = $now->addHours((int) config('democratia.polls.closing_soon_window_hours'));
        $count = 0;

        Poll::query()
            ->where('status', PollStatus::Voting->value)
            ->whereNull('voting_closing_soon_notified_at')
            ->whereBetween('voting_close_at', [$now, $window])
            ->orderBy('id')
            ->chunkById($chunk, function ($polls) use ($audience, &$count): void {
                foreach ($polls as $poll) {
                    try {
                        if (! $poll->claimVotingClosingSoonNotification()) {
                            continue;
                        }

                        $recipients = $audience->withoutBallot($poll);

                        if ($recipients->isNotEmpty()) {
                            Notification::send($recipients, new VotingClosingSoonNotification($poll));
                            $count++;
                        }
                    } catch (Throwable $exception) {
                        $this->reportFailure('remind', $poll, $exception);
                    }
                }
            });

        return $count;
    }

    /**
     * Logs enough to investigate without recording anything secret: no guest
     * tokens, no ballot contents and no option totals.
     */
    private function reportFailure(string $stage, Poll $poll, Throwable $exception): void
    {
        Log::error('polls:advance failed', [
            'stage' => $stage,
            'poll_id' => (int) $poll->getKey(),
            'status' => $poll->status->value,
            'exception' => $exception::class,
            'message' => $exception->getMessage(),
        ]);

        $this->components->error(sprintf('Poll %d could not be processed.', $poll->getKey()));
    }
}
