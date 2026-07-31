<?php

declare(strict_types=1);

return [

    'title' => 'Results',
    'heading' => 'Results',
    'subheading' => 'Published :date.',

    'unavailable' => [
        'heading' => 'Results are not available',
        'body' => 'The result of this poll has not been published. Nobody can see the totals yet, including the organiser.',
    ],

    'winner' => [
        'single' => 'Winner',
        'tied' => 'Tied winners',
        'tie_note' => 'These options are genuinely tied. Democratia does not break real ties at random.',
        'none' => 'No votes were submitted, so there is no result.',
    ],

    'summary' => [
        'invited' => 'People invited',
        'participants' => 'Identified participants',
        'ballots' => 'Votes submitted',
        'options' => 'Options',
        'method' => 'Voting method',
        'anonymous' => 'This poll is anonymous: totals are shown without identifying who voted how.',
        'identified' => 'This poll is not anonymous: participants who voted are listed below.',
    ],

    'table' => [
        'rank' => '#',
        'option' => 'Option',
        'points' => 'Borda points',
        'approvals' => 'Approvals',
        'percentage' => 'Share of votes',
        'distribution' => 'Positions received',
        'tied' => 'Tied',
    ],

    'distribution' => [
        'heading' => 'Ranking distribution',
        'help' => 'How many votes placed each option at each position.',
        'position' => 'Position :position',
        'first_places' => 'First places',
    ],

    'tiebreak' => [
        'heading' => 'Tie-break detail',
        'help' => 'Options are ordered by total score, then by how many first places they received, then second places, and so on. Options still level are reported as tied.',
        'resolved_by' => 'Separated by count of position :position',
        'unresolved' => 'Could not be separated',
    ],

    'participants' => [
        'heading' => 'Who took part',
        'voted' => 'Voted',
        'not_voted' => 'Did not vote',
        'legacy_guest' => 'Legacy guest',
    ],

    'export' => [
        'label' => 'Download CSV',
        'filename' => 'poll-:id-results.csv',
        'columns' => [
            'position' => 'position',
            'option' => 'option',
            'description' => 'description',
            'score' => 'score',
            'approvals' => 'approvals',
            'percentage' => 'percentage_of_votes',
            'tied' => 'tied',
            'first_places' => 'first_places',
        ],
        'meta' => [
            'poll' => 'poll',
            'method' => 'voting_method',
            'ballots' => 'votes_submitted',
            'participants' => 'identified_participants',
            'invited' => 'invited',
            'published_at' => 'results_published_at',
        ],
    ],

    'errors' => [
        'not_published' => 'The results of this poll have not been published.',
    ],

];
