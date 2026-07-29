<?php

declare(strict_types=1);

namespace App\Exceptions;

class TooManyPollOptions extends DomainRuleException
{
    public function __construct(public readonly int $maximum)
    {
        parent::__construct(sprintf('This poll already has its maximum of %d options.', $maximum));
    }

    public function userMessage(): string
    {
        return __('options.errors.too_many', ['count' => $this->maximum]);
    }
}
