<?php

declare(strict_types=1);

namespace App\Exceptions;

class PollNotAcceptingBallots extends DomainRuleException
{
    protected int $status = 409;

    public function __construct()
    {
        parent::__construct('This poll is not accepting ballots right now.');
    }

    public function userMessage(): string
    {
        return __('ballots.errors.not_accepting');
    }
}
