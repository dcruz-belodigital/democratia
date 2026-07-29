<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\PollOption;
use Illuminate\Support\Str;

final readonly class PollOptionInput
{
    public function __construct(
        public string $subject,
        public string $description,
        public string $submittedByName,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated request input
     */
    public static function fromValidated(array $data): self
    {
        return new self(
            subject: Str::of((string) $data['subject'])->squish()->toString(),
            description: trim((string) $data['description']),
            submittedByName: Str::of((string) $data['submitted_by_name'])->squish()->toString(),
        );
    }

    public function normalizedSubject(): string
    {
        return PollOption::normalizeSubject($this->subject);
    }

    /**
     * @return array<string, string>
     */
    public function toAttributes(): array
    {
        return [
            'subject' => $this->subject,
            'normalized_subject' => $this->normalizedSubject(),
            'description' => $this->description,
            'submitted_by_name' => $this->submittedByName,
        ];
    }
}
