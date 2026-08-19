<?php

declare(strict_types=1);

return [

    'poll_invitation' => [
        'title' => 'You were invited to a poll',
        'body' => ':owner invited you to take part in “:poll”.',
        'action' => 'Open the poll',
        'mail_subject' => 'You were invited to “:poll”',
        'mail_line_one' => ':owner has invited you to take part in “:poll” on :app.',
        'mail_line_two' => 'You can add options and cast your vote once the poll reaches those phases.',
    ],

    'voting_opened' => [
        'title' => 'Voting is open',
        'body' => 'Voting for “:poll” is open until :date.',
        'action' => 'Cast your vote',
        'mail_subject' => 'Voting is open for “:poll”',
        'mail_line_one' => 'Voting for “:poll” is now open.',
        'mail_line_two' => 'Voting closes on :date.',
    ],

    'voting_closing_soon' => [
        'title' => 'Voting closes soon',
        'body' => 'Voting for “:poll” closes on :date and your vote is not in yet.',
        'action' => 'Vote before it closes',
        'mail_subject' => 'Last chance to vote in “:poll”',
        'mail_line_one' => 'Voting for “:poll” closes on :date.',
        'mail_line_two' => 'We have not recorded a vote from you yet.',
    ],

    /*
     * A poll changed under the people taking part in it. One key per kind of
     * change rather than a sentence assembled from fragments: the payload stores
     * the key, so the message reads in whatever language the recipient is using
     * when they open it, not the one they had when it was sent.
     */
    'option_reviewed' => [
        'approved' => [
            'title' => 'Your suggestion was approved',
            'body' => '“:option” is now part of “:poll” and people can vote on it.',
            'action' => 'Open the poll',
            'mail_subject' => 'Your suggestion for “:poll” was approved',
            'mail_line_two' => 'Voting closes on :date.',
        ],
        'rejected' => [
            'title' => 'Your suggestion was not accepted',
            'body' => 'The organiser of “:poll” decided not to include “:option”.',
            'action' => 'Open the poll',
            'mail_subject' => 'Your suggestion for “:poll” was not accepted',
            'mail_line_two' => 'Nothing else about your account or your vote changed.',
        ],
        'rejected_with_reason' => [
            'title' => 'Your suggestion was not accepted',
            'body' => 'The organiser of “:poll” decided not to include “:option”, because: :reason',
            'action' => 'Open the poll',
            'mail_subject' => 'Your suggestion for “:poll” was not accepted',
            'mail_line_two' => 'Nothing else about your account or your vote changed.',
        ],
    ],

    'poll_updated' => [
        'votes_cleared' => [
            'title' => 'Your vote was cleared',
            'body' => '“:poll” went back to collecting options, so the votes already cast were removed. You will be able to vote again from :date.',
            'action' => 'Open the poll',
            'mail_subject' => 'Your vote in “:poll” was cleared',
            'mail_line_two' => 'The organiser reopened option collection, which the votes already cast could not survive. Nothing else about your account changed.',
        ],
        'options_reopened' => [
            'title' => 'Option collection reopened',
            'body' => 'Options can be suggested again for “:poll”, until :date.',
            'action' => 'Add an option',
            'mail_subject' => 'Option collection reopened for “:poll”',
            'mail_line_two' => 'Voting will start once collection closes again.',
        ],
        'voting_reopened' => [
            'title' => 'Voting reopened',
            'body' => 'Voting for “:poll” is open again until :date.',
            'action' => 'Cast your vote',
            'mail_subject' => 'Voting reopened for “:poll”',
            'mail_line_two' => 'Votes already submitted were kept and still count.',
        ],
        'schedule_changed' => [
            'title' => 'The schedule changed',
            'body' => 'The dates for “:poll” changed. The next deadline is :date.',
            'action' => 'Open the poll',
            'mail_subject' => 'The schedule for “:poll” changed',
            'mail_line_two' => 'Open the poll to see the full schedule.',
        ],
        'settings_changed' => [
            'title' => 'A poll you are in changed',
            'body' => 'The organiser updated the settings of “:poll”.',
            'action' => 'Open the poll',
            'mail_subject' => '“:poll” was updated',
            'mail_line_two' => 'Open the poll to see what it says now.',
        ],
    ],

    'results_published' => [
        'title' => 'Results published',
        'body' => 'The result of “:poll” is available.',
        'action' => 'See the result',
        'mail_subject' => 'Results are out for “:poll”',
        'mail_line_one' => 'The result of “:poll” has been published.',
        'mail_line_two' => 'Open the poll to see the full breakdown.',
    ],

    'title' => 'Notifications',
    'heading' => 'Notifications',
    'subheading' => 'Anything you were not present for waits here until you read it.',

    'filters' => 'Filter notifications',
    'all' => 'All',
    'unread' => 'Unread',
    'mark_read' => 'Mark as read',
    'mark_all_read' => 'Mark all as read',
    'marked_read_one' => 'Notification marked as read.',
    'marked_all_read' => 'All notifications marked as read.',
    'delete' => 'Delete',
    'deleted' => 'Notification deleted.',
    'dismiss' => 'Dismiss this notification',
    'empty' => 'You have no notifications.',
    'empty_filtered' => 'No notifications match this filter.',
    'retention_note' => 'Notifications you have read are kept for 180 days. Unread ones are kept until you read them.',

    /**
     * The fallback title for a stored notification whose payload no longer carries
     * anything renderable.
     */
    'unavailable' => 'Notification',

    'categories' => [
        'poll' => 'Polls',
        'achievement' => 'Achievements',
        'points' => 'Points',
        'system' => 'System',
    ],

    'bell' => [
        'none' => 'Notifications',
        'with_unread' => 'Notifications, :count unread|Notifications, :count unread',
    ],

    'achievement_unlocked' => [
        'title' => 'Achievement unlocked',
        'body' => 'You unlocked “:achievement” and earned :points points.',
        'action' => 'See your achievements',
    ],

    'daily_reward_claimed' => [
        'title' => 'Daily reward claimed',
        'body' => 'Day :day of your streak. You earned :points points.',
        'action' => 'Go to your dashboard',
    ],

];
