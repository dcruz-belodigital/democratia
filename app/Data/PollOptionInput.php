<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\PollOption;
use Illuminate\Support\Str;

/**
 * What a person typed to propose an option: a subject, and optionally a
 * description. Who proposed it is deliberately not part of this object —
 * attribution is read from the authenticated account, so it can never arrive
 * from a form.
 */
final readonly class PollOptionInput
{
    public function __construct(
        public string $subject,
        public ?string $description = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated request input
     */
    public static function fromValidated(array $data): self
    {
        return new self(
            subject: Str::of((string) $data['subject'])->squish()->toString(),
            description: self::nullableText($data['description'] ?? null),
        );
    }

    public function normalizedSubject(): string
    {
        return PollOption::normalizeSubject($this->subject);
    }

    /**
     * @return array<string, string|null>
     */
    public function toAttributes(): array
    {
        return [
            'subject' => $this->subject,
            'normalized_subject' => $this->normalizedSubject(),
            'description' => $this->description,
        ];
    }

    private static function nullableText(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
