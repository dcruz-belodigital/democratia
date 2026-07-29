<?php

declare(strict_types=1);

namespace App\Enums;

enum PollOptionMode: string
{
    case OwnerOnly = 'owner_only';
    case OpenToParticipants = 'open_to_participants';

    public function label(): string
    {
        return __('enums.poll_option_mode.'.$this->value.'.label');
    }

    public function description(): string
    {
        return __('enums.poll_option_mode.'.$this->value.'.description');
    }

    public function isOpenToParticipants(): bool
    {
        return $this === self::OpenToParticipants;
    }
}
