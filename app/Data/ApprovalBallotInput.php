<?php

declare(strict_types=1);

namespace App\Data;

final readonly class ApprovalBallotInput
{
    /**
     * @param  array<int, int>  $optionIds
     */
    public function __construct(public array $optionIds) {}

    /**
     * @param  array<string, mixed>  $data  validated request input
     */
    public static function fromValidated(array $data): self
    {
        return new self(array_values(array_map('intval', (array) ($data['selections'] ?? []))));
    }
}
