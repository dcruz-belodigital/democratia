<?php

declare(strict_types=1);

namespace App\Exceptions;

class PollNotAcceptingOptions extends DomainRuleException
{
    protected int $status = 409;

    public function __construct()
    {
        parent::__construct('This poll is not accepting options right now.');
    }

    public function userMessage(): string
    {
        return __('options.errors.not_accepting');
    }
}
