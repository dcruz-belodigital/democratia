<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\PollOptionStatus;
use App\Models\PollOption;

/**
 * Tells somebody what became of the option they suggested.
 *
 * Two outcomes, two translation keys, one class — the payload stores the key and
 * its parameters rather than rendered text, so the message reads in whatever
 * language the recipient is using when they open it, and a rejection reason the
 * owner wrote is carried through as a parameter rather than being rewritten.
 */
class OptionReviewedNotification extends PollNotification
{
    public function __construct(public readonly PollOption $option)
    {
        parent::__construct($option->poll);
    }

    /**
     * A rejection carrying a reason is a different sentence from a bare one, not
     * the same sentence with a blank in it — so it gets its own key rather than a
     * template that would read "…because ." when the owner said nothing.
     */
    protected function key(): string
    {
        if ($this->option->status === PollOptionStatus::Rejected && $this->reason() !== null) {
            return 'option_reviewed.rejected_with_reason';
        }

        return 'option_reviewed.'.$this->option->status->value;
    }

    /**
     * @return array<string, string>
     */
    protected function params(): array
    {
        return [
            'poll' => $this->poll->title,
            'option' => $this->option->subject,
            'reason' => (string) $this->reason(),
            'date' => $this->formattedDeadline(),
        ];
    }

    protected function title(): string
    {
        return __($this->group().'.title');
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

    private function reason(): ?string
    {
        $reason = trim((string) ($this->option->rejection_reason ?? ''));

        return $reason === '' ? null : $reason;
    }
}
