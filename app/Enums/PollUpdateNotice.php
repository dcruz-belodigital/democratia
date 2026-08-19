<?php

declare(strict_types=1);

namespace App\Enums;

use App\Data\PollUpdateImpact;

/**
 * Which announcement a poll's participants get when its owner changes it.
 *
 * A notification stores a translation key rather than a rendered sentence, so
 * somebody who switches language reads their whole history in the new one. That
 * rules out assembling "what changed" from fragments at send time — the wording has
 * to exist as a template. So the many possible edits are collapsed here into the
 * few that are worth waking somebody for, each with a sentence of its own, most
 * consequential first.
 *
 * The values are stored in notification payloads and are therefore part of the
 * database contract: renaming a case rewrites the history of every row that used it.
 */
enum PollUpdateNotice: string
{
    case VotesCleared = 'votes_cleared';
    case OptionsReopened = 'options_reopened';
    case VotingReopened = 'voting_reopened';
    case ScheduleChanged = 'schedule_changed';
    case SettingsChanged = 'settings_changed';

    /**
     * The announcement this change deserves, or null when there is nothing to say.
     *
     * A poll moving *forward* into voting or into published results is not
     * announced here: those phases have their own notifications, sent by the
     * transition that reached them, and saying it twice would be worse than saying
     * it once.
     */
    public static function for(PollUpdateImpact $impact): ?self
    {
        return match (true) {
            $impact->discardsBallots() => self::VotesCleared,
            $impact->to === PollStatus::CollectingOptions && $impact->from !== PollStatus::CollectingOptions => self::OptionsReopened,
            $impact->to === PollStatus::Voting && $impact->from->sequence() > PollStatus::Voting->sequence() => self::VotingReopened,
            $impact->scheduleChanged() => self::ScheduleChanged,
            $impact->changedAttributes !== [] => self::SettingsChanged,
            default => null,
        };
    }
}
