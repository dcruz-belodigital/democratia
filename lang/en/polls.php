<?php

declare(strict_types=1);

return [

    'index' => [
        'title' => 'Polls',
        'heading' => 'Polls',
        'subheading' => 'Everything you own, were invited to, or have taken part in.',
        'empty' => 'You have no polls yet.',
        'empty_action' => 'Create your first poll',
    ],

    'create' => [
        'title' => 'New poll',
        'heading' => 'Create a poll',
        'subheading' => 'Your poll is saved as a draft first, so you can review everything before anyone sees it.',
        'submit' => 'Save draft',
        'created' => 'Draft created. Review it and publish when you are ready.',
    ],

    'edit' => [
        'title' => 'Edit poll',
        'heading' => 'Poll settings',
        'subheading' => 'Settings that would invalidate existing ballots are locked once voting has started.',
        'submit' => 'Save settings',
        'updated' => 'Poll settings saved.',
        'locked_notice' => 'Voting has started, so the voting method, the options and the schedule that has already elapsed can no longer change.',
    ],

    'show' => [
        'title' => 'Manage poll',
        'activity_title' => 'Activity',
        'activity_empty' => 'Nothing has happened yet.',
        'participation_title' => 'Participation',
        'participation_note' => 'Option totals stay hidden until results are published — even from you.',
        'lifecycle_title' => 'Lifecycle',
        'link_title' => 'Participant link',
        'link_note' => 'Anyone with this link can take part. Regenerating it makes the previous link stop working immediately.',
        'link_private_note' => 'Only the people you invite can use this link. Everyone else gets an access error.',
        'regenerate_link' => 'Regenerate link',
        'regenerate_confirm' => 'The current link will stop working for everyone who has it. Continue?',
        'regenerated' => 'A new participant link has been generated. The previous one no longer works.',
        'danger_title' => 'Danger zone',
        'delete_confirm' => 'This draft and its options will be deleted permanently. Continue?',
        'deleted' => 'Draft deleted.',
        'delete_note' => 'Only drafts can be deleted. Once a poll is published it can be cancelled, which keeps the record intact.',
    ],

    'fields' => [
        'title' => 'Title',
        'title_help' => 'What is being decided?',
        'description' => 'Description',
        'description_help' => 'Optional context shown to everyone who opens the poll.',
        'instructions' => 'Instructions for participants',
        'instructions_help' => 'Optional guidance shown on the option and voting screens.',
        'visibility' => 'Who can take part',
        'voting_method' => 'How people vote',
        'option_mode' => 'Who adds the options',
        'approval_selection_limit' => 'Maximum options a participant may approve',
        'approval_selection_limit_help' => 'Must be at least one.',
        'max_participants' => 'Maximum number of participants',
        'max_participants_help' => 'Leave empty for no limit.',
        'timezone' => 'Time zone',
        'timezone_help' => 'All dates below are entered and shown in this time zone. They are stored in UTC.',
        'options_open_at' => 'Option collection opens',
        'options_close_at' => 'Option collection closes',
        'voting_open_at' => 'Voting opens',
        'voting_close_at' => 'Voting closes',
        'publish_results_automatically' => 'Publish results automatically when voting closes',
        'publish_results_automatically_help' => 'Turn this off to publish the result yourself.',
        'allow_ballot_edits' => 'Participants may change their ballot until voting closes',
        'allow_participant_option_edits' => 'Participants may edit or withdraw their own option while collection is open',
        'show_option_submitter_names' => 'Show who submitted each option',
        'anonymous_results' => 'Keep results anonymous',
        'anonymous_results_help' => 'When on, results show totals only and never who voted how.',
        'invitees' => 'Invite people',
        'invitees_help' => 'Search registered people by name or email address. Only invited people can open a private poll.',
    ],

    'sections' => [
        'basics' => 'What is being decided',
        'basics_help' => 'Give the poll a clear title so participants recognise it in their dashboard.',
        'method' => 'Voting method',
        'method_help' => 'This cannot change once the first ballot is cast.',
        'schedule' => 'Schedule',
        'schedule_help' => 'Option collection must open before it closes, and voting must open after collection closes.',
        'access' => 'Access',
        'access_help' => 'Public polls work through an unguessable link. Private polls require an invitation.',
        'behaviour' => 'Participation rules',
        'behaviour_help' => 'These control what participants may change after they have taken part.',
    ],

    'card' => [
        'owner' => 'You own this poll',
        'participant' => 'You were invited',
        'voted' => 'You have voted',
        'next_deadline' => 'Next deadline',
        'no_deadline' => 'No upcoming deadline',
        'action_publish' => 'Review and publish',
        'action_add_options' => 'Add options',
        'action_vote' => 'Vote now',
        'action_edit_ballot' => 'Change your ballot',
        'action_view_results' => 'See results',
        'action_manage' => 'Manage',
        'action_open' => 'Open',
        'awaiting_results' => 'Waiting for results',
        'ballots_submitted' => ':count of :total have voted',
    ],

    'stats' => [
        'invited' => 'Invited',
        'participants' => 'Identified participants',
        'ballots' => 'Ballots submitted',
        'options' => 'Options',
        'turnout' => 'Turnout',
    ],

    'schedule' => [
        'collecting_until' => 'Collecting options until :date',
        'collection_closed_voting_opens' => 'Collection closed. Voting opens :date',
        'voting_until' => 'Voting until :date',
        'voting_closed_at' => 'Voting closed :date',
        'results_published_at' => 'Results published :date',
        'cancelled_at' => 'Cancelled :date',
        'timezone_note' => 'Times shown in :timezone.',
    ],

    'transitions' => [
        'publish' => [
            'label' => 'Publish poll',
            'confirmation' => 'Participants will be able to open this poll. Continue?',
            'done' => 'Poll published.',
        ],
        'start-option-collection' => [
            'label' => 'Start collecting options now',
            'confirmation' => 'Option collection will open immediately. Continue?',
            'done' => 'Option collection is open.',
        ],
        'close-option-collection' => [
            'label' => 'Close option collection now',
            'confirmation' => 'No further options can be submitted. Continue?',
            'done' => 'Option collection closed.',
        ],
        'start-voting' => [
            'label' => 'Start voting now',
            'confirmation' => 'Voting will open immediately and the options become permanent. Continue?',
            'done' => 'Voting is open.',
        ],
        'close-voting' => [
            'label' => 'Close voting now',
            'confirmation' => 'Nobody will be able to vote or change their ballot after this. Continue?',
            'done' => 'Voting closed.',
        ],
        'publish-results' => [
            'label' => 'Publish results',
            'confirmation' => 'Everyone who can see this poll will be able to see the result. Continue?',
            'done' => 'Results published.',
        ],
        'unpublish-results' => [
            'label' => 'Withdraw results',
            'confirmation' => 'Results will be hidden again. Participants who already saw them cannot unsee them. Continue?',
            'done' => 'Results are hidden again.',
        ],
        'cancel' => [
            'label' => 'Cancel poll',
            'confirmation' => 'The poll will be closed permanently. Ballots already submitted are kept for the record. Continue?',
            'done' => 'Poll cancelled.',
        ],
    ],

    'invitations' => [
        'title' => 'Invitations',
        'heading' => 'Who can take part',
        'subheading' => 'Private polls are visible only to the people listed here.',
        'search_label' => 'Find someone',
        'search_placeholder' => 'Name or email address',
        'search_hint' => 'Type at least two characters.',
        'invite' => 'Invite',
        'invited' => ':count person invited.|:count people invited.',
        'none_invited' => 'Nobody has been invited yet.',
        'revoke' => 'Revoke access',
        'revoke_confirm' => 'This person will lose access to the poll. A ballot they already submitted is kept and still counts. Continue?',
        'revoked' => 'Access revoked.',
        'already_invited' => 'Already invited',
        'selected' => 'Selected to invite',
        'remove_selection' => 'Remove from selection',
        'ballot_kept_note' => 'Revoking access after a ballot exists keeps the ballot for audit integrity and blocks further changes.',
        'public_notice' => 'This poll is public, so invitations are not needed. Anyone with the link can take part.',
    ],

    'errors' => [
        'invalid_transition' => 'That is not possible while the poll is :status. Reload the page and try again.',
        'insufficient_options' => 'At least :count option is needed before voting can start.|At least :count options are needed before voting can start.',
        'voting_method_locked' => 'The voting method cannot change because ballots have already been submitted.',
        'schedule_not_chronological' => 'The schedule must run in order: collection opens, collection closes, voting opens, voting closes.',
        'not_deletable' => 'Only drafts can be deleted. Cancel the poll instead.',
        'at_capacity' => 'This poll has reached its maximum number of participants.',
        'private_requires_invitation' => 'This poll is private. Ask the organiser for an invitation.',
    ],

    'timezones' => [
        'label' => 'Time zone',
    ],

];
