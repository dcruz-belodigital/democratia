<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Thrown when an option is edited or removed after ballots could reference it.
 * The database enforces the same rule through RESTRICT foreign keys.
 */
class PollOptionsAreImmutable extends DomainRuleException
{
    protected int $status = 409;

    public function __construct()
    {
        parent::__construct('Options can no longer be changed once voting has started.');
    }

    public function userMessage(): string
    {
        return __('options.errors.immutable');
    }
}
