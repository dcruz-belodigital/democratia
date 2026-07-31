<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Poll;
use App\Models\User;

class PollInvitationNotification extends PollNotification
{
    public function __construct(Poll $poll, public readonly User $invitedBy)
    {
        parent::__construct($poll);
    }

    protected function key(): string
    {
        return 'poll_invitation';
    }

    /**
     * Carries the inviter's name as well as the poll's, which the shared base does
     * not know about.
     *
     * @return array<string, string>
     */
    protected function params(): array
    {
        return [
            ...parent::params(),
            'owner' => $this->invitedBy->name,
        ];
    }

    protected function title(): string
    {
        return __($this->group().'.title');
    }

    protected function body(): string
    {
        return __($this->group().'.body', [
            'owner' => $this->invitedBy->name,
            'poll' => $this->poll->title,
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
                'owner' => $this->invitedBy->name,
                'poll' => $this->poll->title,
                'app' => config('app.name'),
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
        return route('poll.show', $this->poll);
    }
}
