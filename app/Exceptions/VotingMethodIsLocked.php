<?php

declare(strict_types=1);

namespace App\Exceptions;

class VotingMethodIsLocked extends DomainRuleException
{
    protected int $status = 409;

    public function __construct()
    {
        parent::__construct('The voting method cannot change once ballots exist.');
    }

    public function userMessage(): string
    {
        return __('polls.errors.voting_method_locked');
    }
}
