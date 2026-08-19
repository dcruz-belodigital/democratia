<?php

declare(strict_types=1);

namespace App\Actions\PollOptions;

use App\Actions\Polls\LogPollActivity;
use App\Data\PollOptionInput;
use App\Enums\PollActivityEvent;
use App\Enums\PollOptionStatus;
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

            /*
             * The two checks below count deliberately different sets, and the
             * asymmetry is the point rather than an oversight.
             *
             * The cap counts every row a poll has ever accumulated, rejected ones
             * included. It is an abuse ceiling, and excluding rejections would make
             * submit-reject-resubmit an unbounded loop that costs the owner a click
             * each time and costs the attacker nothing.
             *
             * The duplicate check ignores rejections. A refused suggestion must not
             * become a permanent veto on its subject — and telling a stranger their
             * idea is a "duplicate" of something they cannot see would leak both the
             * existence and the wording of an option the owner turned down.
             */
            if ($poll->options()->count() >= $maximum) {
                throw new TooManyPollOptions($maximum);
            }

            if ($poll->options()->notRejected()->where('normalized_subject', $input->normalizedSubject())->exists()) {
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
            $option->status = $this->initialStatus($poll, $asOwner);
            $option->save();

            $this->log->handle($poll, PollActivityEvent::OptionAdded, $actor, $participant, [
                'poll_option_id' => (int) $option->getKey(),
            ]);

            return $option;
        });
    }

    /**
     * Whether this option counts straight away.
     *
     * Pending only where the owner asked to review what participants suggest, and
     * only for suggestions that are not their own — an owner does not queue work
     * for themselves, and the setting is about what other people add.
     */
    private function initialStatus(Poll $poll, bool $asOwner): PollOptionStatus
    {
        return $poll->moderatesParticipantOptions() && ! $asOwner
            ? PollOptionStatus::Pending
            : PollOptionStatus::Approved;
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
