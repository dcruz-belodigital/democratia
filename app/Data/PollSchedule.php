<?php

declare(strict_types=1);

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * The four scheduled moments of a poll, always in UTC.
 */
final readonly class PollSchedule
{
    public function __construct(
        public CarbonImmutable $optionsOpenAt,
        public CarbonImmutable $optionsCloseAt,
        public CarbonImmutable $votingOpenAt,
        public CarbonImmutable $votingCloseAt,
    ) {}

    public function isChronological(): bool
    {
        return $this->optionsOpenAt->lessThanOrEqualTo($this->optionsCloseAt)
            && $this->optionsCloseAt->lessThanOrEqualTo($this->votingOpenAt)
            && $this->votingOpenAt->lessThan($this->votingCloseAt);
    }
}
