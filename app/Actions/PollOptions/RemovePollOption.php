<?php

declare(strict_types=1);

namespace App\Actions\PollOptions;

use App\Actions\Polls\LogPollActivity;
use App\Enums\PollActivityEvent;
use App\Enums\PollStatus;
use App\Exceptions\PollOptionsAreImmutable;
use App\Models\Participant;
use App\Models\PollOption;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RemovePollOption
{
    public function __construct(private readonly LogPollActivity $log) {}

    /**
     * An option that any ballot refers to is never removed. The RESTRICT foreign
     * keys on ballot_preferences and ballot_selections enforce the same rule at
     * the database level.
     *
     * @throws PollOptionsAreImmutable
     */
    public function handle(
        PollOption $option,
        ?User $actor = null,
        ?Participant $participant = null,
        bool $asOwner = false,
    ): void {
        DB::transaction(function () use ($option, $actor, $participant, $asOwner): void {
            $poll = $option->poll;

            $removable = $asOwner
                ? in_array($poll->status, [PollStatus::Draft, PollStatus::CollectingOptions], true)
                : $poll->acceptsOptionsAt();

            if (! $removable) {
                throw new PollOptionsAreImmutable;
            }

            if ($option->ballotPreferences()->exists() || $option->ballotSelections()->exists()) {
                throw new PollOptionsAreImmutable;
            }

            $optionId = (int) $option->getKey();
            $option->delete();

            $this->log->handle($poll, PollActivityEvent::OptionRemoved, $actor, $participant, [
                'poll_option_id' => $optionId,
            ]);
        });
    }
}
