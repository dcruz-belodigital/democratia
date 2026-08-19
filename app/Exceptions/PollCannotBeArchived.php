<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\PollStatus;

class PollCannotBeArchived extends DomainRuleException
{
    protected int $status = 409;

    private function __construct(private readonly PollStatus $pollStatus, string $message)
    {
        parent::__construct($message);
    }

    public static function whileRunning(PollStatus $status): self
    {
        return new self($status, "A poll that is [{$status->value}] is still asking something of its participants.");
    }

    public function userMessage(): string
    {
        return __('polls.errors.not_archivable', ['status' => $this->pollStatus->label()]);
    }
}
