<?php

declare(strict_types=1);

namespace App\Exceptions;

class InsufficientPollOptions extends DomainRuleException
{
    protected int $status = 409;

    public function __construct(public readonly int $minimum)
    {
        parent::__construct(sprintf('At least %d options are required before voting can start.', $minimum));
    }

    public function userMessage(): string
    {
        return trans_choice('polls.errors.insufficient_options', $this->minimum, ['count' => $this->minimum]);
    }
}
