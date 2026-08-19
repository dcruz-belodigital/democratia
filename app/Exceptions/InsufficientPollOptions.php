<?php

declare(strict_types=1);

namespace App\Exceptions;

class InsufficientPollOptions extends DomainRuleException
{
    protected int $status = 409;

    public function __construct(
        public readonly int $minimum,
        public readonly int $pending = 0,
    ) {
        parent::__construct(sprintf(
            'At least %d approved options are required before voting can start (%d awaiting approval).',
            $minimum,
            $pending,
        ));
    }

    /**
     * An owner staring at five suggestions must not be told the poll needs two.
     *
     * The count that blocks voting is of *approved* options, so when some are still
     * waiting the honest message is the one that says so — otherwise the error
     * describes a poll the owner is not looking at.
     */
    public function userMessage(): string
    {
        if ($this->pending > 0) {
            return trans_choice('polls.errors.insufficient_approved_options', $this->pending, [
                'count' => $this->minimum,
                'pending' => $this->pending,
            ]);
        }

        return trans_choice('polls.errors.insufficient_options', $this->minimum, ['count' => $this->minimum]);
    }
}
