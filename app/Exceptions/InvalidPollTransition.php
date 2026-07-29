<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\PollStatus;
use App\Enums\PollTransition;

class InvalidPollTransition extends DomainRuleException
{
    protected int $status = 409;

    public function __construct(
        public readonly PollStatus $from,
        public readonly ?PollStatus $to = null,
        public readonly ?PollTransition $transition = null,
    ) {
        parent::__construct(sprintf(
            'Poll cannot move from %s to %s.',
            $from->value,
            $to?->value ?? 'the requested status',
        ));
    }

    public static function for(PollTransition $transition, PollStatus $from): self
    {
        return new self($from, $transition->targetStatus(), $transition);
    }

    public function userMessage(): string
    {
        return __('polls.errors.invalid_transition', ['status' => $this->from->label()]);
    }

    /**
     * @return array<string, string|null>
     */
    public function context(): array
    {
        return [
            'from' => $this->from->value,
            'to' => $this->to?->value,
            'transition' => $this->transition?->value,
        ];
    }
}
