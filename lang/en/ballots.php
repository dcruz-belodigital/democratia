<?php

declare(strict_types=1);

return [

    'start' => 'Start voting',
    'edit' => 'Change your ballot',
    'title' => 'Vote',

    'ranking' => [
        'heading' => 'Rank the options',
        'instructions' => 'Put the option you prefer most at the top. Every option must be given a position.',
        'keyboard_help' => 'Use the up and down buttons, or drag an option, to change its position. Each button is reachable by keyboard.',
        'position' => 'Position :position',
        'position_of' => 'Position :position of :total',
        'submit' => 'Submit ranking',
        'scoring_note' => 'Scored with a Borda count: with :count options, first place is worth :top points and last place none.',
    ],

    'approval' => [
        'heading' => 'Choose the options you approve',
        'instructions_one' => 'Select exactly one option.',
        'instructions_many' => 'Select between one and :max options.',
        'selected_count' => ':count of :max selected',
        'submit' => 'Submit selection',
        'scoring_note' => 'Each option you select receives one point.',
    ],

    'confirm' => [
        'heading' => 'Confirm your ballot',
        'body' => 'Check your ballot below. :editable',
        'editable' => 'You can change it until voting closes.',
        'not_editable' => 'Once submitted it cannot be changed.',
        'submit' => 'Confirm and submit',
        'back' => 'Go back and change it',
    ],

    'receipt' => [
        'title' => 'Ballot recorded',
        'heading' => 'Your ballot was recorded',
        'submitted_at' => 'Recorded on :date',
        'updated_at' => 'Last changed on :date',
        'body_editable' => 'You may change your ballot until voting closes on :date.',
        'body_final' => 'Your ballot is final.',
        'results_note' => 'Results are not available yet. You will be able to see them once the organiser publishes them.',
        'results_available' => 'Results for this poll have been published.',
        'your_ranking' => 'Your ranking',
        'your_selection' => 'Your selection',
    ],

    'submitted' => 'Your ballot was recorded.',
    'updated' => 'Your ballot was updated.',

    'guest' => [
        'heading' => 'Tell us who you are',
        'body' => 'Your name is shown with anything you submit. It identifies you to this browser only — it does not prove who you are.',
        'name_label' => 'Display name',
        'submit' => 'Continue',
        'cookie_note' => 'We store a cookie in this browser so you can come back to what you submitted. Clearing it, or using another browser, starts a new participation.',
        'joined' => 'Welcome, :name.',
        'change_name' => 'Change name',
    ],

    'errors' => [
        'not_accepting' => 'Voting is not open for this poll right now.',
        'already_submitted' => 'A ballot has already been recorded for you and this poll does not allow changes.',
        'incomplete_ranking' => 'Every option must be ranked exactly once.',
        'duplicate_option' => 'The same option was sent more than once.',
        'duplicate_rank' => 'Two options cannot share the same position.',
        'unknown_option' => 'The ballot refers to an option that does not belong to this poll.',
        'too_few_selections' => 'Select at least one option.',
        'too_many_selections' => 'Select no more than :count option.|Select no more than :count options.',
        'edits_not_allowed' => 'This poll does not allow ballots to be changed.',
        'no_participant' => 'Tell us your name before voting.',
    ],

];
