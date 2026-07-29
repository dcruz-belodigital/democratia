<?php

declare(strict_types=1);

namespace App\Enums;

enum PollInvitationStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Revoked = 'revoked';

    public function label(): string
    {
        return __('enums.poll_invitation_status.'.$this->value.'.label');
    }

    public function grantsAccess(): bool
    {
        return $this !== self::Revoked;
    }
}
