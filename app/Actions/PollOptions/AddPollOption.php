<?php

declare(strict_types=1);

namespace App\Actions\PollOptions;

use App\Actions\Polls\LogPollActivity;
use App\Data\PollOptionInput;
use App\Enums\PollActivityEvent;
use App\Enums\PollStatus;
use App\Exceptions\DuplicatePollOptionSubject;
use App\Exceptions\PollNotAcceptingOptions;
use App\Exceptions\TooManyPollOptions;
use App\Models\Participant;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AddPollOption
{
    public function __construct(private readonly LogPollActivity $log) {}

    /**
     * @param  bool  $asOwner  owners may seed options while the poll is a draft
     *
     * @throws PollNotAcceptingOptions|DuplicatePollOptionSubject|TooManyPollOptions
     */
    public function handle(
        Poll $poll,
        PollOptionInput $input,
        ?User $actor = null,
        ?Participant $participant = null,
        bool $asOwner = false,
    ): PollOption {
        return DB::transaction(function () use ($poll, $input, $actor, $participant, $asOwner): PollOption {
            $this->assertAcceptingOptions($poll, $asOwner);

            $maximum = (int) config('democratia.polls.maximum_options');

            if ($poll->options()->count() >= $maximum) {
                throw new TooManyPollOptions($maximum);
            }

            if ($poll->options()->where('normalized_subject', $input->normalizedSubject())->exists()) {
                throw new DuplicatePollOptionSubject;
            }

            $option = new PollOption($input->toAttributes());
            $option->poll()->associate($poll);

            // Attribution comes from the account, never from the submitted form.
            // `submitted_by_name` is left null: the name is read back through the
            // relation so a renamed profile stays correct everywhere.
            $option->submitted_by_user_id = $participant?->user_id ?? $actor?->getKey();
            $option->participant_id = $participant?->getKey();
            $option->normalized_subject = $input->normalizedSubject();
            $option->position = (int) $poll->options()->max('position') + 1;
            $option->save();

            $this->log->handle($poll, PollActivityEvent::OptionAdded, $actor, $participant, [
                'poll_option_id' => (int) $option->getKey(),
            ]);

            return $option;
        });
    }

    private function assertAcceptingOptions(Poll $poll, bool $asOwner): void
    {
        if ($asOwner && $poll->status === PollStatus::Draft) {
            return;
        }

        if (! $poll->acceptsOptionsAt()) {
            throw new PollNotAcceptingOptions;
        }
    }
}
