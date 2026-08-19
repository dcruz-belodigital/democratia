<?php

declare(strict_types=1);

namespace App\Actions\PollOptions;

use App\Actions\Polls\LogPollActivity;
use App\Data\PollOptionInput;
use App\Enums\PollActivityEvent;
use App\Enums\PollOptionStatus;
use App\Enums\PollStatus;
use App\Exceptions\DuplicatePollOptionSubject;
use App\Exceptions\PollOptionsAreImmutable;
use App\Models\Participant;
use App\Models\PollOption;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdatePollOption
{
    public function __construct(private readonly LogPollActivity $log) {}

    /**
     * @throws PollOptionsAreImmutable|DuplicatePollOptionSubject
     */
    public function handle(
        PollOption $option,
        PollOptionInput $input,
        ?User $actor = null,
        ?Participant $participant = null,
        bool $asOwner = false,
    ): PollOption {
        return DB::transaction(function () use ($option, $input, $actor, $participant, $asOwner): PollOption {
            $poll = $option->poll;

            $editable = $asOwner
                ? in_array($poll->status, [PollStatus::Draft, PollStatus::CollectingOptions], true)
                : $poll->acceptsOptionsAt();

            if (! $editable) {
                throw new PollOptionsAreImmutable;
            }

            $duplicate = $poll->options()
                ->notRejected()
                ->where('normalized_subject', $input->normalizedSubject())
                ->whereKeyNot($option->getKey())
                ->exists();

            if ($duplicate) {
                throw new DuplicatePollOptionSubject;
            }

            $option->fill($input->toAttributes());
            $option->normalized_subject = $input->normalizedSubject();

            /*
             * A participant rewriting what they proposed sends it back for review;
             * expanding the description of the same proposal does not. The owner
             * approved a suggestion, and `normalized_subject` changing is exactly
             * the definition of a different one. An owner editing needs no review —
             * they are the reviewer.
             */
            $rewritten = $option->getOriginal('normalized_subject') !== $input->normalizedSubject();

            if ($rewritten && ! $asOwner && $poll->moderatesParticipantOptions()) {
                $option->status = PollOptionStatus::Pending;
                $option->reviewed_at = null;
                $option->reviewed_by_user_id = null;
                $option->rejection_reason = null;
            }

            $option->save();

            $this->log->handle($poll, PollActivityEvent::OptionUpdated, $actor, $participant, [
                'poll_option_id' => (int) $option->getKey(),
            ]);

            return $option;
        });
    }
}
