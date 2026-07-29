<?php

declare(strict_types=1);

namespace App\Actions\Ballots;

use App\Data\RankingBallotInput;
use App\Exceptions\InvalidBallotContents;
use App\Models\Ballot;
use App\Models\Participant;
use App\Models\Poll;
use App\Models\User;
use Carbon\CarbonImmutable;

class SubmitRankingBallot extends PersistBallot
{
    /**
     * Nothing about the submitted order is trusted. The set of option ids must
     * match the poll's own options exactly, and the ranks must form a complete
     * permutation of 1..n before a single row is written.
     *
     * @throws InvalidBallotContents
     */
    public function handle(
        Poll $poll,
        Participant $participant,
        RankingBallotInput $input,
        ?User $actor = null,
    ): Ballot {
        return $this->persist($poll, $participant, $actor, function (Ballot $ballot, Poll $poll) use ($input): void {
            $ranks = $this->validated($poll, $input);
            $now = CarbonImmutable::now();

            $ballot->preferences()->delete();
            $ballot->preferences()->insert(array_map(
                fn (int $optionId): array => [
                    'ballot_id' => $ballot->getKey(),
                    'poll_option_id' => $optionId,
                    'rank' => $ranks[$optionId],
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                array_keys($ranks),
            ));
        });
    }

    /**
     * @return array<int, int> option id => rank
     *
     * @throws InvalidBallotContents
     */
    private function validated(Poll $poll, RankingBallotInput $input): array
    {
        $eligible = $this->eligibleOptionIds($poll);
        $submitted = array_keys($input->ranks);

        if (count($submitted) !== count(array_unique($submitted))) {
            throw InvalidBallotContents::duplicateOption();
        }

        if (array_diff($submitted, $eligible) !== []) {
            throw InvalidBallotContents::unknownOption();
        }

        if (count($submitted) !== count($eligible)) {
            throw InvalidBallotContents::incompleteRanking();
        }

        $ranks = array_values($input->ranks);

        if (count($ranks) !== count(array_unique($ranks))) {
            throw InvalidBallotContents::duplicateRank();
        }

        sort($ranks);

        if ($ranks !== range(1, count($eligible))) {
            throw InvalidBallotContents::incompleteRanking();
        }

        return $input->ranks;
    }
}
