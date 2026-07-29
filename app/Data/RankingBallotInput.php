<?php

declare(strict_types=1);

namespace App\Data;

final readonly class RankingBallotInput
{
    /**
     * @param  array<int, int>  $ranks  option id => rank, 1 being most preferred
     */
    public function __construct(public array $ranks) {}

    /**
     * @param  array<string, mixed>  $data  validated request input
     */
    public static function fromValidated(array $data): self
    {
        $ranks = [];

        foreach ((array) ($data['rankings'] ?? []) as $optionId => $rank) {
            $ranks[(int) $optionId] = (int) $rank;
        }

        return new self($ranks);
    }
}
