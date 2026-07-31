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
