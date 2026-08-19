<?php

declare(strict_types=1);

namespace App\Enums;

enum PollActivityEvent: string
{
    case PollCreated = 'poll_created';
    case PollUpdated = 'poll_updated';
    case PollPublished = 'poll_published';
    case OptionCollectionStarted = 'option_collection_started';
    case OptionCollectionClosed = 'option_collection_closed';
    case VotingStarted = 'voting_started';
    case PhaseRewound = 'phase_rewound';
    case VotingClosed = 'voting_closed';
    case ResultsPublished = 'results_published';
    case ResultsUnpublished = 'results_unpublished';
    case PollCancelled = 'poll_cancelled';
    case PollArchived = 'poll_archived';
    case PollRestored = 'poll_restored';
    case PublicIdRegenerated = 'public_id_regenerated';
    case OptionAdded = 'option_added';
    case OptionUpdated = 'option_updated';
    case OptionApproved = 'option_approved';
    case OptionRejected = 'option_rejected';
    case OptionRemoved = 'option_removed';
    case OptionsReordered = 'options_reordered';
    case UsersInvited = 'users_invited';
    case InvitationRevoked = 'invitation_revoked';
    case ParticipantJoined = 'participant_joined';
    case BallotSubmitted = 'ballot_submitted';
    case BallotUpdated = 'ballot_updated';

    public function label(): string
    {
        return __('enums.poll_activity_event.'.$this->value);
    }
}
