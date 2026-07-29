<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What an account is allowed to reach.
 *
 * `Member` is the ordinary account: it owns the polls it creates and takes part
 * in the polls it is invited to. `Admin` additionally administers the platform —
 * it manages accounts and reaches every poll regardless of ownership.
 *
 * One rule is not a role rule and therefore still applies to an admin: totals
 * stay unreachable until results are published. That restriction already applies
 * to a poll's own owner, so lifting it for admins would change the product's
 * central promise rather than merely grant access. See PollPolicy::viewResults().
 */
enum UserRole: string
{
    case Member = 'member';
    case Admin = 'admin';

    public function label(): string
    {
        return __('enums.user_role.'.$this->value.'.label');
    }

    public function description(): string
    {
        return __('enums.user_role.'.$this->value.'.description');
    }

    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }

    public function badgeVariant(): string
    {
        return $this === self::Admin ? 'accent' : 'neutral';
    }
}
