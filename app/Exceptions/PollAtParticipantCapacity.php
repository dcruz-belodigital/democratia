<?php

declare(strict_types=1);

namespace App\Exceptions;

class PollAtParticipantCapacity extends DomainRuleException
{
    protected int $status = 409;

    public function __construct()
    {
        parent::__construct('This poll has reached its participant limit.');
    }

    public function userMessage(): string
    {
        return __('polls.errors.at_capacity');
    }
}
