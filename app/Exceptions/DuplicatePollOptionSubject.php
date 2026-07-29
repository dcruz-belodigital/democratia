<?php

declare(strict_types=1);

namespace App\Exceptions;

class DuplicatePollOptionSubject extends DomainRuleException
{
    public function __construct()
    {
        parent::__construct('An option with an equivalent subject already exists in this poll.');
    }

    public function userMessage(): string
    {
        return __('options.errors.duplicate_subject');
    }
}
