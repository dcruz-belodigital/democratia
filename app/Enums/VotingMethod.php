<?php

declare(strict_types=1);

namespace App\Enums;

enum VotingMethod: string
{
    case Ranking = 'ranking';
    case Approval = 'approval';

    public function label(): string
    {
        return __('enums.voting_method.'.$this->value.'.label');
    }

    public function description(): string
    {
        return __('enums.voting_method.'.$this->value.'.description');
    }

    public function isRanking(): bool
    {
        return $this === self::Ranking;
    }

    public function isApproval(): bool
    {
        return $this === self::Approval;
    }

    public function requiresSelectionLimit(): bool
    {
        return $this === self::Approval;
    }
}
