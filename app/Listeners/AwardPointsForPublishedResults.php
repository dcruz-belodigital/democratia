<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Points\AwardPollCompletionPoints;
use App\Actions\Points\AwardWinningOptionPoints;
use App\Events\PollResultsPublished;

/**
 * Credits the winning contributor, now that there is a published winner to credit.
 *
 * Completion is attempted here as well as on close, because results can be
 * published for a poll whose voting closed before these rules existed — or whose
 * close event was missed. The idempotency key makes the second attempt free
 * whenever it already happened.
 */
class AwardPointsForPublishedResults
{
    public function __construct(
        private readonly AwardPollCompletionPoints $completion,
        private readonly AwardWinningOptionPoints $winners,
    ) {}

    public function handle(PollResultsPublished $event): void
    {
        $this->completion->handle($event->poll);
        $this->winners->handle($event->poll);
    }
}
