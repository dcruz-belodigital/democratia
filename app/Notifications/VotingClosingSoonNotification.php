<?php

declare(strict_types=1);

namespace App\Notifications;

class VotingClosingSoonNotification extends PollNotification
{
    protected function key(): string
    {
        return 'voting_closing_soon';
    }

    protected function title(): string
    {
        return __($this->group().'.title');
    }

    protected function body(): string
    {
        return __($this->group().'.body', [
            'poll' => $this->poll->title,
            'date' => $this->formattedDeadline(),
        ]);
    }

    protected function mailSubject(): string
    {
        return __($this->group().'.mail_subject', ['poll' => $this->poll->title]);
    }

    /**
     * @return array<int, string>
     */
    protected function mailLines(): array
    {
        return [
            __($this->group().'.mail_line_one', [
                'poll' => $this->poll->title,
                'date' => $this->formattedDeadline(),
            ]),
            __($this->group().'.mail_line_two'),
        ];
    }

    protected function actionLabel(): string
    {
        return __($this->group().'.action');
    }

    protected function url(): string
    {
        return route('poll.ballot.create', $this->poll);
    }
}
