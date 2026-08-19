<?php

declare(strict_types=1);

namespace App\Actions\PollOptions;

use App\Actions\Polls\LogPollActivity;
use App\Enums\PollActivityEvent;
use App\Enums\PollOptionStatus;
use App\Enums\PollStatus;
use App\Events\PollOptionReviewed;
use App\Exceptions\PollOptionsAreImmutable;
use App\Models\PollOption;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The owner's decision about a suggestion somebody made.
 *
 * Approving and rejecting are one action because they are one decision with two
 * answers: the same window, the same authorization, the same audit entry shape and
 * the same person to tell. Splitting them would mean two classes differing by a
 * constant.
 *
 * **The window is wider than the submission window, deliberately.** Options stop
 * being accepted at `options_close_at`, but a poll stays at `CollectingOptions`
 * until voting opens — so an owner who let collection close with suggestions still
 * in the queue can still deal with them, right up to the moment voting starts.
 * That is exactly what `PollPolicy::manageOptions` allows, which is why this
 * action is authorized by it and does not invent a window of its own.
 *
 * Once voting has started the poll's options are frozen, and the guard below is
 * what freezes them. Everything downstream depends on it: the Borda scorer derives
 * every point value from the size of the option list, so a set that could change
 * after a ballot existed would silently rewrite scores already cast.
 */
class ReviewPollOption
{
    public function __construct(private readonly LogPollActivity $log) {}

    /**
     * @throws PollOptionsAreImmutable
     */
    public function approve(PollOption $option, User $actor): PollOption
    {
        return $this->decide($option, PollOptionStatus::Approved, $actor, null);
    }

    /**
     * @param  string|null  $reason  shown to the person who suggested it
     *
     * @throws PollOptionsAreImmutable
     */
    public function reject(PollOption $option, User $actor, ?string $reason = null): PollOption
    {
        return $this->decide($option, PollOptionStatus::Rejected, $actor, $reason);
    }

    private function decide(PollOption $option, PollOptionStatus $status, User $actor, ?string $reason): PollOption
    {
        $option = DB::transaction(function () use ($option, $status, $actor, $reason): PollOption {
            $poll = $option->poll;

            /*
             * Two guards, and the second is the one that matters.
             *
             * The phase check repeats the policy, because a request can be replayed
             * after voting has opened. The ballot check states the invariant
             * directly: no option changes what it is once somebody has voted on the
             * set it belongs to. Inferring that from the phase rules alone takes
             * five steps and stops being true the moment anybody relaxes one of them
             * for an unrelated reason.
             */
            if (! in_array($poll->status, [PollStatus::Draft, PollStatus::CollectingOptions], true)) {
                throw new PollOptionsAreImmutable;
            }

            if ($poll->ballots()->exists()) {
                throw new PollOptionsAreImmutable;
            }

            $option->status = $status;
            $option->reviewed_at = CarbonImmutable::now();
            $option->reviewed_by_user_id = $actor->getKey();
            $option->rejection_reason = $status === PollOptionStatus::Rejected ? $reason : null;
            $option->save();

            $this->log->handle(
                $poll,
                $status === PollOptionStatus::Approved
                    ? PollActivityEvent::OptionApproved
                    : PollActivityEvent::OptionRejected,
                $actor,
                metadata: ['poll_option_id' => (int) $option->getKey()],
            );

            return $option;
        });

        PollOptionReviewed::dispatch($option, $actor);

        return $option;
    }
}
