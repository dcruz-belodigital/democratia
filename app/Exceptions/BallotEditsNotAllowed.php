<?php

declare(strict_types=1);

namespace App\Exceptions;

class BallotEditsNotAllowed extends DomainRuleException
{
    protected int $status = 409;

    public function __construct()
    {
        parent::__construct('This poll does not allow a submitted ballot to be changed.');
    }

    public function userMessage(): string
    {
        return __('ballots.errors.already_submitted');
    }
}
