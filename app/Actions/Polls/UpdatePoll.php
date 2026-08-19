<?php

declare(strict_types=1);

namespace App\Actions\Polls;

use App\Data\PollConfiguration;
use App\Data\PollUpdateImpact;
use App\Enums\PollActivityEvent;
use App\Enums\PollOptionStatus;
use App\Enums\PollStatus;
use App\Enums\PollUpdateNotice;
use App\Events\PollUpdated;
use App\Exceptions\VotingMethodIsLocked;
use App\Models\Poll;
use App\Models\User;
use App\Support\PollUpdateAnalyser;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class UpdatePoll
{
    public function __construct(
        private readonly LogPollActivity $log,
        private readonly InviteUsersToPoll $invite,
        private readonly PollUpdateAnalyser $analyser,
        private readonly RealignPollWithSchedule $realign,
    ) {}

    /**
     * Saves the settings and brings the poll into the phase they describe.
     *
     * A poll's phase is derived from its schedule, so a schedule edit is a phase
     * change waiting to happen: an owner who moves the close of option collection
     * an hour into the future is asking for collection to reopen, and this is where
     * that is carried out rather than left for the next scheduler run to notice.
     *
     * The consequences are worked out from the state at this moment, not from what
     * the form was rendered against. The owner has already been shown and confirmed
     * a reading of them, but a request can be replayed and a clock keeps running, so
     * what participants are told describes what actually happened here.
     *
     * The voting method is the one setting that is genuinely immutable once a
     * ballot exists: the ballot rows are shaped by it, and no amount of confirming
     * makes a ranking readable as an approval.
     */
    public function handle(Poll $poll, PollConfiguration $configuration, User $actor): Poll
    {
        [$poll, $impact] = DB::transaction(function () use ($poll, $configuration, $actor): array {
            if ($configuration->votingMethod !== $poll->voting_method && $poll->ballots()->exists()) {
                throw new VotingMethodIsLocked;
            }

            $impact = $this->analyser->analyse($poll, $configuration);

            $poll->fill($configuration->toAttributes());
            $poll->save();

            $approved = $this->approveStrandedOptions($poll);

            $discarded = $this->realign->handle($poll, $actor);

            $this->log->handle($poll, PollActivityEvent::PollUpdated, $actor, metadata: [
                'changed' => $impact->changedAttributes,
                'status' => $poll->status->value,
                'discarded_ballots' => $discarded,
                'approved_options' => $approved,
            ]);

            if ($configuration->inviteeIds !== []) {
                $this->invite->handle($poll, $configuration->inviteeIds, $actor);
            }

            return [$poll, $impact];
        });

        $this->announce($poll, $impact, $actor);

        return $poll;
    }

    /**
     * Approves whatever was waiting, when the poll stops requiring approval.
     *
     * Turning moderation off is a statement that nothing needs approving, so
     * leaving suggestions pending would strand them: unvotable, uncounted, and with
     * the screen that could have released them now gone. It also happens when the
     * poll stops letting participants add options at all, because the configuration
     * normalises the flag off in that case.
     *
     * Rejected options stay rejected. The setting going away does not unmake a
     * decision the owner took, and resurrecting something they refused would be the
     * opposite of what they asked for.
     *
     * Runs before the phase is realigned, because realignment reads how many options
     * can be voted on and these have just become some of them.
     *
     * @return int how many were released
     */
    private function approveStrandedOptions(Poll $poll): int
    {
        if ($poll->moderatesParticipantOptions()) {
            return 0;
        }

        return $poll->pendingOptions()->update([
            'status' => PollOptionStatus::Approved->value,
            'reviewed_at' => CarbonImmutable::now(),
        ]);
    }

    /**
     * Tells the participants what changed, once the change is safely persisted.
     *
     * Drafts are silent: nobody is taking part in one yet. The forward moves a
     * schedule edit can cause — voting opening, results being published — announce
     * themselves through their own transitions, so PollUpdateNotice deliberately
     * has nothing to say about them.
     */
    private function announce(Poll $poll, PollUpdateImpact $impact, User $actor): void
    {
        if ($impact->from === PollStatus::Draft) {
            return;
        }

        $notice = PollUpdateNotice::for($impact);

        if ($notice === null) {
            return;
        }

        PollUpdated::dispatch($poll, $notice, $actor);
    }
}
