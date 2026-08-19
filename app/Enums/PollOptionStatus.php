<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where an option stands with the poll's owner.
 *
 * Only polls that ask for it ever leave `Approved` — every option on every other
 * poll is approved the moment it is written, which is what makes moderation
 * something an owner opts into rather than something the rest of the application
 * has to know about.
 *
 * The values are stored, so they are part of the database contract: renaming a
 * case rewrites the history of every row that used it.
 */
enum PollOptionStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return __('enums.poll_option_status.'.$this->value.'.label');
    }

    /**
     * Whether people may vote on this option.
     *
     * The single question the rest of the application asks. An option that was
     * never reviewed is not votable for the same reason a rejected one is not —
     * nobody said it could be — but the two are kept apart because "nobody
     * decided" and "somebody said no" are different things to have to explain to
     * the person who suggested it.
     */
    public function isApproved(): bool
    {
        return $this === self::Approved;
    }

    public function isPending(): bool
    {
        return $this === self::Pending;
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }
}
