<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * The last line of defence on result secrecy. The policy already refuses to
 * authorize an unpublished result; this makes it impossible to compute totals
 * even from a mistaken internal call.
 */
class PollResultsNotPublished extends DomainRuleException
{
    protected int $status = 403;

    public function __construct()
    {
        parent::__construct('Results for this poll have not been published.');
    }

    public function userMessage(): string
    {
        return __('results.errors.not_published');
    }
}
