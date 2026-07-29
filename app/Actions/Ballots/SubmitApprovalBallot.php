<?php

declare(strict_types=1);

namespace App\Actions\Ballots;

use App\Data\ApprovalBallotInput;
use App\Exceptions\InvalidBallotContents;
use App\Models\Ballot;
use App\Models\Participant;
use App\Models\Poll;
use App\Models\User;
use Carbon\CarbonImmutable;

class SubmitApprovalBallot extends PersistBallot
{
    /**
     * At least one selection is required — an empty approval ballot would be
     * indistinguishable from not voting — and no more than the poll's limit.
     * The limit is re-checked here because a disabled checkbox protects nothing.
     *
     * @throws InvalidBallotContents
     */
    public function handle(
        Poll $poll,
        Participant $participant,
        ApprovalBallotInput $input,
        ?User $actor = null,
    ): Ballot {
        return $this->persist($poll, $participant, $actor, function (Ballot $ballot, Poll $poll) use ($input): void {
            $selections = $this->validated($poll, $input);
            $now = CarbonImmutable::now();

            $ballot->selections()->delete();
            $ballot->selections()->insert(array_map(
                fn (int $optionId): array => [
                    'ballot_id' => $ballot->getKey(),
                    'poll_option_id' => $optionId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                $selections,
            ));
        });
    }

    /**
     * @return array<int, int>
     *
     * @throws InvalidBallotContents
     */
    private function validated(Poll $poll, ApprovalBallotInput $input): array
    {
        $submitted = $input->optionIds;

        if (count($submitted) !== count(array_unique($submitted))) {
            throw InvalidBallotContents::duplicateOption();
        }

        if ($submitted === []) {
            throw InvalidBallotContents::tooFewSelections();
        }

        if (array_diff($submitted, $this->eligibleOptionIds($poll)) !== []) {
            throw InvalidBallotContents::unknownOption();
        }

        $limit = $poll->approval_selection_limit ?? 1;

        if (count($submitted) > $limit) {
            throw InvalidBallotContents::tooManySelections($limit);
        }

        return array_values($submitted);
    }
}
