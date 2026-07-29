<?php

declare(strict_types=1);

namespace App\Exceptions;

class UserCannotBeDeleted extends DomainRuleException
{
    protected int $status = 409;

    private function __construct(private readonly string $translationKey, string $message)
    {
        parent::__construct($message);
    }

    public static function isSelf(): self
    {
        return new self('cannot_delete_self', 'An administrator cannot delete their own account.');
    }

    public static function holdsRecords(): self
    {
        return new self('user_has_records', 'This account owns polls or has taken part in one.');
    }

    public function userMessage(): string
    {
        return __('admin.errors.'.$this->translationKey);
    }
}
