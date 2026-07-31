<?php

declare(strict_types=1);

namespace App\Data;

use App\Data\Scoring\Scoreboard;
use App\Data\Scoring\ScoredOption;
use App\Models\Poll;
use App\Models\PollOption;
use Illuminate\Support\Collection;

final readonly class PollResults
{
    /**
     * @param  Collection<int, PollOption>  $options  keyed by option id
     * @param  Collection<int, array{name: string, voted: bool, legacy_guest: bool}>  $participants
     *                                                                                               empty when the poll is anonymous
     */
    public function __construct(
        public Poll $poll,
        public Scoreboard $scoreboard,
        public Collection $options,
        public ?int $invitedCount,
        public int $participantCount,
        public Collection $participants,
    ) {}

    public function ballotCount(): int
    {
        return $this->scoreboard->ballotCount;
    }

    /**
     * @return array<int, PollOption>
     */
    public function winners(): array
    {
        return array_values(array_filter(array_map(
            fn (int $optionId): ?PollOption => $this->options->get($optionId),
            $this->scoreboard->winnerOptionIds,
        )));
    }

    public function optionFor(ScoredOption $entry): ?PollOption
    {
        return $this->options->get($entry->optionId);
    }

    /**
     * The highest rank any ballot could award, used to size the distribution
     * table for ranking polls.
     */
    public function rankCount(): int
    {
        return $this->options->count();
    }
}
