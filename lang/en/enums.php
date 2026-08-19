<?php

declare(strict_types=1);

return [

    'poll_visibility' => [
        'public' => [
            'label' => 'Public',
            'description' => 'Anyone holding the poll link can take part, no account needed.',
        ],
        'private' => [
            'label' => 'Private',
            'description' => 'Only the registered people you invite can see or take part in the poll.',
        ],
    ],

    'poll_status' => [
        'draft' => [
            'label' => 'Draft',
            'description' => 'Only you can see this poll. Publish it when you are ready.',
        ],
        'collecting_options' => [
            'label' => 'Collecting options',
            'description' => 'Options are being gathered. Voting has not started yet.',
        ],
        'voting' => [
            'label' => 'Voting',
            'description' => 'Voting is open. Results stay hidden until the poll is published.',
        ],
        'closed' => [
            'label' => 'Closed',
            'description' => 'Voting has finished. Results have not been published yet.',
        ],
        'results_published' => [
            'label' => 'Results published',
            'description' => 'The result is final and visible to everyone who can see this poll.',
        ],
        'cancelled' => [
            'label' => 'Cancelled',
            'description' => 'This poll was cancelled and can no longer be used.',
        ],
    ],

    'poll_option_mode' => [
        'owner_only' => [
            'label' => 'Only I add options',
            'description' => 'You decide the full list of options before voting starts.',
        ],
        'open_to_participants' => [
            'label' => 'Participants may add options',
            'description' => 'Anyone who can access the poll may propose options while collection is open.',
        ],
    ],

    'voting_method' => [
        'ranking' => [
            'label' => 'Ranked preference',
            'description' => 'Participants order every option from most to least preferred. Scored with a Borda count.',
        ],
        'approval' => [
            'label' => 'Approval',
            'description' => 'Participants pick the options they approve of. Each selection is worth one point.',
        ],
    ],

    'user_role' => [
        'member' => [
            'label' => 'Member',
            'description' => 'Creates and takes part in polls. The ordinary account.',
        ],
        'admin' => [
            'label' => 'Administrator',
            'description' => 'Manages every account and reaches every poll on the platform.',
        ],
    ],

    'poll_invitation_status' => [
        'pending' => ['label' => 'Invited'],
        'accepted' => ['label' => 'Joined'],
        'revoked' => ['label' => 'Access revoked'],
    ],

    'poll_option_status' => [
        'pending' => ['label' => 'Awaiting approval'],
        'approved' => ['label' => 'Approved'],
        'rejected' => ['label' => 'Not accepted'],
    ],

    'poll_archive_filter' => [
        'current' => 'Current polls',
        'archived' => 'Archived polls',
    ],

    'poll_activity_event' => [
        'poll_created' => 'Poll created',
        'poll_updated' => 'Poll settings changed',
        'poll_published' => 'Poll published',
        'option_collection_started' => 'Option collection started',
        'option_collection_closed' => 'Option collection closed',
        'voting_started' => 'Voting started',
        'phase_rewound' => 'Stage moved back',
        'voting_closed' => 'Voting closed',
        'results_published' => 'Results published',
        'results_unpublished' => 'Results withdrawn from view',
        'poll_cancelled' => 'Poll cancelled',
        'poll_archived' => 'Poll archived',
        'poll_restored' => 'Poll restored',
        'public_id_regenerated' => 'Public link regenerated',
        'option_added' => 'Option added',
        'option_updated' => 'Option edited',
        'option_approved' => 'Option approved',
        'option_rejected' => 'Option rejected',
        'option_removed' => 'Option removed',
        'options_reordered' => 'Options reordered',
        'users_invited' => 'People invited',
        'invitation_revoked' => 'Invitation revoked',
        'participant_joined' => 'Participant joined',
        'ballot_submitted' => 'Vote submitted',
        'ballot_updated' => 'Vote updated',
    ],

];
