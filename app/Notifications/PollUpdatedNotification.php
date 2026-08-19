<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\PollUpdateNotice;
use App\Models\Poll;
use App\Support\PollPhaseResolver;
use Carbon\CarbonImmutable;

/**
 * Tells a participant that the poll they are taking part in has changed under
 * them, and what that means for what they are being asked to do.
 *
 * Which sentence they get is chosen by PollUpdateNotice; every variant lives in
 * the language files under its own key, so the message is a template rather than
 * assembled text and reads in whatever language the recipient is using now.
 */
class PollUpdatedNotification extends PollNotification
{
    public function __construct(Poll $poll, private readonly PollUpdateNotice $notice)
    {
        parent::__construct($poll);
    }

    protected function key(): string
    {
        return 'poll_updated.'.$this->notice->value;
    }

    protected function title(): string
    {
        return __($this->group().'.title', ['poll' => $this->poll->title]);
    }

    protected function body(): string
    {
        return __($this->group().'.body', $this->params());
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
            $this->body(),
            __($this->group().'.mail_line_two', $this->params()),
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

    /**
     * The deadline that matters after the change, which is not always the close of
     * voting: a poll sent back to collecting options is asking for options again,
     * and the date the reader needs is the one they have to submit them by.
     */
    protected function formattedDeadline(): string
    {
        $deadline = app(PollPhaseResolver::class)->nextDeadline(
            $this->poll->status,
            $this->poll->schedule(),
            CarbonImmutable::now(),
        ) ?? CarbonImmutable::instance($this->poll->voting_close_at);

        return $deadline->setTimezone($this->poll->timezone)->isoFormat('LLL');
    }
}
