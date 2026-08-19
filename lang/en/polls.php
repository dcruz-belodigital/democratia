<?php

declare(strict_types=1);

return [

    'public' => [
        'title' => 'Public polls',
        'heading' => 'Public polls',
        'subheading' => 'Polls open for anyone to read. Sign in to take part in one.',
        'search_placeholder' => 'Search by title',
        'empty' => 'No polls are listed publicly at the moment.',
        'empty_filtered' => 'No public polls match these filters.',
        'directory_note' => 'This directory lists only polls whose organiser chose to advertise them. Public polls shared by link alone are readable but not listed here, and private polls never appear.',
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
        'subheading' => 'The schedule decides which stage the poll is in, so changing a date takes effect straight away.',
        'submit' => 'Save settings',
        'updated' => 'Poll settings saved.',
        'live_notice' => 'This poll is already running. Moving a date can take it to a different stage as soon as you save — you are shown exactly what will happen before anything changes.',
        'locked_notice' => 'Votes have already been cast. The voting method can no longer change, and moving the schedule back to option collection deletes those votes permanently. You are shown exactly what will happen before anything changes.',
    ],

    'show' => [
        'title' => 'Manage poll',
        'activity_title' => 'Activity',
        'activity_empty' => 'Nothing has happened yet.',
        'status_title' => 'Stage',
        'participation_title' => 'Participation',
        'participation_note' => 'Option totals stay hidden until results are published — even from you.',
        'lifecycle_title' => 'Lifecycle',
        'link_title' => 'Participant link',
        'link_note' => 'Anyone with this link can take part. Regenerating it makes the previous link stop working immediately.',
        'link_private_note' => 'Only the people you invite can use this link. Everyone else gets an access error.',
        'regenerate_link' => 'Regenerate link',
        'regenerate_confirm' => 'The current link will stop working for everyone who has it. Continue?',
        'regenerated' => 'A new participant link has been generated. The previous one no longer works.',
        'danger_title' => 'Archive',
        'archived' => 'Poll archived. You can find it under the archived filter.',
        'restored' => 'Poll restored.',
        'purged' => 'Poll deleted permanently.',
    ],

    'fields' => [
        'title' => 'Title',
        'title_help' => 'What is being decided?',
        'description' => 'Description',
        'description_help' => 'Optional context shown to everyone who opens the poll.',
        'instructions' => 'Instructions for participants',
        'instructions_help' => 'Optional guidance shown on the option and voting screens.',
        'visibility' => 'Who can take part',
        'is_discoverable' => 'List this poll in the public directory',
        'is_discoverable_help' => 'Anyone can then find it by browsing. Leave this off to share it by link only — it stays readable to whoever you send the link to, but is not advertised anywhere.',
        'voting_method' => 'How people vote',
        'option_mode' => 'Who adds the options',
        'require_option_approval' => 'I approve suggestions before anyone can vote on them',
        'require_option_approval_help' => 'Options you add yourself are always live. Anything a participant suggests waits for you, and stays out of the poll if you never accept it.',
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
        'allow_ballot_edits' => 'Participants may change their vote until voting closes',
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
        'method_help' => 'This cannot change once the first vote is cast.',
        'schedule' => 'Schedule',
        'schedule_help' => 'Option collection must open before it closes, and voting must open after collection closes.',
        'access' => 'Access',
        'access_help' => 'Public polls work through an unguessable link. Private polls require an invitation.',
        'behaviour' => 'Participation rules',
        'behaviour_help' => 'These control what participants may change after they have taken part.',
    ],

    'roles' => [
        'owner' => 'You own this',
        'invited' => 'You were invited',
        'participant' => 'You took part',
    ],

    'participation' => [
        'needs_vote' => 'Needs your vote',
        'voted' => 'You have voted',
        'not_started' => 'Not started',
        'completed' => 'Finished',
    ],

    'review' => [
        'heading' => 'Review before publishing',
        'subheading' => 'Nobody else can reach this poll yet. Check that it says what you meant, then publish.',
        'collection' => 'Collecting options',
        'voting' => 'Voting',
        'between' => ':from until :to',
        'listed' => 'listed in the public directory',
        'link_only' => 'shared by link only, not listed',
        'options_open' => 'Participants may suggest options while collection is open.',
        'options_owner_only' => 'Only you add options. Participants vote on the list you write.',
        'options_moderated' => 'Suggestions from participants wait for the organiser before anybody can vote on them.',
        'ranking_all' => 'Voters must place every option in order, from best to worst.',
        'approval_limit' => 'Voters may approve up to :count option.|Voters may approve up to :count options.',
        'ballot_edits_allowed' => 'Voters may change their vote until voting closes.',
        'ballot_edits_refused' => 'A vote is final once submitted.',
        'results_anonymous' => 'Results show totals only, never who chose what.',
        'results_named' => 'Results also list who took part and whether they voted — never how they voted.',
        'submitters_shown' => 'Suggested options are credited to the person who proposed them.',
        'submitters_hidden' => 'Suggested options are shown without their author.',
        'results_automatic' => 'Results are published automatically when voting closes.',
        'results_manual' => 'You publish the results yourself, when you are ready.',
        'needs_options_owner' => 'Add at least :count option before voting can start. You have :current.|Add at least :count options before voting can start. You have :current.',
        'needs_options_participants' => 'Voting needs at least :count option, and you have :current. Participants can suggest them during collection.|Voting needs at least :count options, and you have :current. Participants can suggest them during collection.',
    ],

    'list' => [
        'poll' => 'Poll',
        'stage' => 'Stage',
        'you' => 'You',
        'action' => 'Action',
    ],

    'card' => [
        'owner' => 'You own this poll',
        'participant' => 'You were invited',
        'voted' => 'You have voted',
        'next_deadline' => 'Next deadline',
        'no_deadline' => 'No upcoming deadline',
        'owned_by_you' => 'You run this poll',
        'run_by' => 'Run by :name',
        'action_publish' => 'Review and publish',
        'action_add_options' => 'Add options',
        'action_vote' => 'Vote now',
        'action_edit_ballot' => 'Change vote',
        'action_view_results' => 'See results',
        'action_manage' => 'Manage',
        'action_open' => 'Open',
        'awaiting_results' => 'Waiting for results',
        'ballots_submitted' => ':count of :total have voted',
    ],

    'stats' => [
        'invited' => 'Invited',
        'participants' => 'Identified participants',
        'ballots' => 'Votes submitted',
        'options' => 'Options',
        'pending_options' => 'Awaiting your approval',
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
            'confirmation' => 'Nobody will be able to vote or change their vote after this. Continue?',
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
            'confirmation' => 'The poll will be closed permanently. Votes already submitted are kept for the record. Continue?',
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
        'revoke_confirm' => 'This person will lose access to the poll. A vote they already submitted is kept and still counts. Continue?',
        'revoked' => 'Access revoked.',
        'already_invited' => 'Already invited',
        'selected' => 'Selected to invite',
        'remove_selection' => 'Remove from selection',
        'ballot_kept_note' => 'Revoking access after a vote exists keeps the vote for audit integrity and blocks further changes.',
        'public_notice' => 'This poll is public, so invitations are not needed. Anyone with the link can take part.',
    ],

    /*
     * The consequences of a settings change, shown to the owner before it is
     * written and assembled one sentence per thing that happens. Deliberately not
     * one paragraph: an owner about to delete forty votes should be able to find
     * that line without reading around it.
     */
    'impact' => [
        'heading' => 'These changes affect the poll as it stands',
        'intro' => 'Here is what happens the moment you save.',
        'phase_change' => 'The poll is at “:from” and moves straight to “:to”.',
        'phase_unchanged' => 'The poll stays at “:status”.',
        'deadline_moved' => ':field moves from :before to :after.',
        'options_reopened' => 'Option collection reopens, so options can be added, edited and withdrawn again.',
        'ballots_discarded' => 'The :count vote already submitted is deleted permanently.|All :count votes already submitted are deleted permanently.',
        'points_reversed' => 'The points those votes earned are taken back.',
        'results_withdrawn' => 'The published results are hidden again. Anyone who has already seen them cannot unsee them.',
        'voting_opens' => 'Voting opens immediately and the list of options becomes final.',
        'voting_resumes' => 'Voting opens again and the votes already cast are kept.',
        'voting_closes' => 'Voting closes immediately and no further votes can be cast.',
        'poll_closes' => 'The poll closes immediately, without a voting stage.',
        'results_published' => 'The results are published immediately to everyone who can see the poll.',
        'participants_notified' => 'Everyone taking part is notified of what changed.',
        'irreversible' => 'Deleted votes cannot be recovered.',
        'confirm' => 'Save anyway',
        'keep_editing' => 'Keep editing',
    ],

    /*
     * Archiving. The word "delete" is deliberately absent from everything an owner
     * sees here — archiving is reversible and nothing is destroyed, and calling it
     * deletion would make people hesitate over a safe action and trust an unsafe one.
     * It appears once, on the administrator's permanent removal, where it is true.
     */
    'archive' => [
        'badge' => 'Archived',
        'banner_title' => 'This poll is archived',
        'banner' => 'Archived on :date. Nobody can open it, its link no longer works, and nothing about it can be changed until it is restored.',
        'note' => 'Archiving puts the poll away. It leaves every list and its link stops working, but nothing is lost and you can bring it back whenever you like.',
        'action' => 'Archive poll',
        'confirm' => 'The poll will leave every list and its participant link will stop working. You can restore it at any time. Continue?',
        'restore_note' => 'Restoring puts the poll back where it was, with its options, votes and history intact.',
        'restore_action' => 'Restore poll',
        'restore_confirm' => 'The poll becomes visible again to everyone who could see it before. Continue?',
        'purge_note' => 'Deleting permanently destroys this poll, every vote cast in it and its entire history. Only an administrator can do this, and nothing can undo it.',
        'purge_action' => 'Delete permanently',
        'purge_confirm' => '“:title” and its :ballots vote will be destroyed for good, along with its options, participants and history. Points earned from it are taken back. This cannot be undone. Continue?|“:title” and all :ballots votes will be destroyed for good, along with its options, participants and history. Points earned from it are taken back. This cannot be undone. Continue?',
    ],

    'errors' => [
        'invalid_transition' => 'That is not possible while the poll is :status. Reload the page and try again.',
        'insufficient_options' => 'At least :count option is needed before voting can start.|At least :count options are needed before voting can start.',
        'insufficient_approved_options' => 'Voting needs at least :count approved options, and :pending suggestion is still waiting for you. Approve or refuse it first.|Voting needs at least :count approved options, and :pending suggestions are still waiting for you. Approve or refuse them first.',
        'voting_method_locked' => 'The voting method cannot change because votes have already been submitted.',
        'schedule_not_chronological' => 'The schedule must run in order: collection opens, collection closes, voting opens, voting closes.',
        'not_archivable' => 'A poll that is :status is still asking something of its participants. Cancel it first, then archive it.',
        'already_archived' => 'This poll is already archived.',
        'not_archived' => 'Only an archived poll can be restored or deleted.',
        'archived' => 'This poll is archived. Restore it before changing anything.',
        'purge_admin_only' => 'Only an administrator can delete a poll permanently. Archiving it is reversible; this is not.',
        'at_capacity' => 'This poll has reached its maximum number of participants.',
        'private_requires_invitation' => 'This poll is private. Ask the organiser for an invitation.',
    ],

    'timezones' => [
        'label' => 'Time zone',
    ],

    'pin' => [
        'pin' => 'Pin to the top',
        'unpin' => 'Unpin',
        'pinned' => '“:title” is pinned to the top of your polls.',
        'unpinned' => '“:title” is no longer pinned.',
        'label' => 'Pinned',
    ],

];
