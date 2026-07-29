<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Poll;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Shared shape for the four poll notifications: an in-app database record plus
 * a queued email. Queued so a slow mail server never delays a web response, and
 * dispatched after commit so a listener can never email about a poll change that
 * has not been persisted.
 */
abstract class PollNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Poll $poll)
    {
        $this->afterCommit();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'poll_id' => (int) $this->poll->getKey(),
            'poll_title' => $this->poll->title,
            'title' => $this->title(),
            'body' => $this->body(),
            'action' => $this->actionLabel(),
            'url' => $this->url(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->mailSubject())
            ->greeting(__('emails.greeting', ['name' => $notifiable->name]));

        foreach ($this->mailLines() as $line) {
            $message->line($line);
        }

        return $message
            ->action($this->actionLabel(), $this->url())
            ->salutation(__('emails.salutation', ['app' => config('app.name')]));
    }

    protected function group(): string
    {
        return 'notifications.'.$this->key();
    }

    protected function formattedDeadline(): string
    {
        return $this->poll->voting_close_at
            ->setTimezone($this->poll->timezone)
            ->isoFormat('LLL');
    }

    abstract protected function key(): string;

    abstract protected function title(): string;

    abstract protected function body(): string;

    abstract protected function mailSubject(): string;

    /**
     * @return array<int, string>
     */
    abstract protected function mailLines(): array;

    abstract protected function actionLabel(): string;

    abstract protected function url(): string;
}
