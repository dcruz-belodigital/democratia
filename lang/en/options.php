<?php

declare(strict_types=1);

return [

    'title' => 'Options',
    'heading' => 'Options',
    'manage_heading' => 'Manage options',
    'manage_subheading' => 'Options become permanent as soon as voting starts, because votes refer to them.',

    'count' => ':count option|:count options',
    'empty' => 'No options have been added yet.',
    'empty_owner' => 'Add at least :count options so people have something to vote on.',
    'empty_participant' => 'Nobody has proposed anything yet. Be the first.',

    'fields' => [
        'subject' => 'Option',
        'subject_help' => 'A short name for what is being proposed.',
        'description' => 'Description',
        'description_help' => 'Optional. Explain the option so participants can compare fairly. Plain text only.',
        'attribution_note' => 'This will be credited to :name, the name on your profile.',
    ],

    'add' => [
        'heading' => 'Add an option',
        'submit' => 'Add option',
        'added' => 'Option added.',
    ],

    'edit' => [
        'heading' => 'Edit option',
        'submit' => 'Save option',
        'updated' => 'Option updated.',
    ],

    'remove' => [
        'confirm' => 'This option will be removed from the poll. Continue?',
        'removed' => 'Option removed.',
    ],

    'reorder' => [
        'heading' => 'Display order',
        'help' => 'This is the order participants see before they vote. It has no effect on scoring.',
        'saved' => 'Order saved.',
    ],

    'submitted_by' => 'Proposed by :name',
    'submitted_by_unknown' => 'Submitter no longer on the platform',
    'submitted_by_you' => 'Proposed by you',
    'submitted_anonymously' => 'Submitter hidden',
    'your_option' => 'Your option',

    'participant' => [
        'closed_notice' => 'Option collection is closed for this poll.',
        'owner_only_notice' => 'Only the organiser adds options to this poll.',
        'opens_at' => 'Option collection opens :date.',
        'closes_at' => 'Option collection closes :date.',
    ],

    /*
     * Reviewing what participants suggest. The verb is "approve" and its refusal is
     * "not accepted" rather than "rejected" — the owner is deciding what the poll
     * asks people to choose between, not judging the person who suggested it.
     */
    'moderation' => [
        'approve' => 'Approve',
        'reject' => 'Do not accept',
        'approved' => 'Option approved. It is now part of the poll.',
        'rejected' => 'Option not accepted. It stays on the record but nobody will vote on it.',
        'reason' => 'Reason',
        'reason_placeholder' => 'Why not? (optional)',
        'reason_help' => 'A reason is optional, and is shown to the person who suggested it.',
        'rejected_because' => 'Not accepted: :reason',
        'rejected_note' => 'This suggestion was not accepted, so it is not on the ballot.',
        'pending_note' => 'Waiting for the organiser to approve it. Nobody else can see it yet.',
        'awaiting_heading' => 'Waiting for you',
        'awaiting_note' => 'Voting cannot start until each of these is approved or refused.',
    ],

    'errors' => [
        'not_accepting' => 'This poll is not accepting options right now.',
        'immutable' => 'Options can no longer be changed because voting has started.',
        'duplicate_subject' => 'An option with a very similar name already exists in this poll.',
        'blank_after_trim' => 'This field cannot be only spaces or punctuation.',
        'not_your_option' => 'You can only change an option you submitted yourself.',
        'edits_not_allowed' => 'The organiser has not allowed participants to change their options.',
        'too_many' => 'This poll has reached its maximum of :count options.',
    ],

];
