<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\PollOptionMode;
use App\Enums\PollVisibility;
use App\Enums\VotingMethod;
use Carbon\CarbonImmutable;

/**
 * Everything an owner can configure about a poll, already normalised: the four
 * scheduled moments arrive as local strings in the poll's time zone and leave
 * as UTC instants.
 */
final readonly class PollConfiguration
{
    /**
     * @param  array<int, int>  $inviteeIds
     */
    public function __construct(
        public string $title,
        public ?string $description,
        public ?string $instructions,
        public PollVisibility $visibility,
        public bool $isDiscoverable,
        public VotingMethod $votingMethod,
        public PollOptionMode $optionMode,
        public bool $requireOptionApproval,
        public ?int $approvalSelectionLimit,
        public ?int $maxParticipants,
        public string $timezone,
        public PollSchedule $schedule,
        public bool $publishResultsAutomatically,
        public bool $allowBallotEdits,
        public bool $allowParticipantOptionEdits,
        public bool $showOptionSubmitterNames,
        public bool $anonymousResults,
        public array $inviteeIds = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated request input
     */
    public static function fromValidated(array $data): self
    {
        $timezone = (string) $data['timezone'];
        $visibility = PollVisibility::from((string) $data['visibility']);
        $votingMethod = VotingMethod::from((string) $data['voting_method']);
        $optionMode = PollOptionMode::from((string) $data['option_mode']);

        return new self(
            title: trim((string) $data['title']),
            description: self::nullableText($data['description'] ?? null),
            instructions: self::nullableText($data['instructions'] ?? null),
            visibility: $visibility,
            // Only a public poll can be advertised. Forcing this here rather than
            // trusting the form means a private poll cannot be listed by posting
            // the flag directly, whatever the interface last rendered.
            isDiscoverable: $visibility->isPublic() && (bool) ($data['is_discoverable'] ?? false),
            votingMethod: $votingMethod,
            optionMode: $optionMode,
            // Only a poll participants may add to can moderate what they add. Forcing
            // this here rather than trusting the form means a poll only its owner adds
            // options to cannot be left carrying a moderation flag by posting it.
            requireOptionApproval: $optionMode->isOpenToParticipants()
                && (bool) ($data['require_option_approval'] ?? false),
            approvalSelectionLimit: $votingMethod->requiresSelectionLimit()
                ? (int) $data['approval_selection_limit']
                : null,
            maxParticipants: isset($data['max_participants']) && $data['max_participants'] !== null && $data['max_participants'] !== ''
                ? (int) $data['max_participants']
                : null,
            timezone: $timezone,
            schedule: new PollSchedule(
                self::toUtc((string) $data['options_open_at'], $timezone),
                self::toUtc((string) $data['options_close_at'], $timezone),
                self::toUtc((string) $data['voting_open_at'], $timezone),
                self::toUtc((string) $data['voting_close_at'], $timezone),
            ),
            publishResultsAutomatically: (bool) ($data['publish_results_automatically'] ?? false),
            allowBallotEdits: (bool) ($data['allow_ballot_edits'] ?? false),
            allowParticipantOptionEdits: (bool) ($data['allow_participant_option_edits'] ?? false),
            showOptionSubmitterNames: (bool) ($data['show_option_submitter_names'] ?? false),
            anonymousResults: (bool) ($data['anonymous_results'] ?? false),
            inviteeIds: $visibility->isPrivate()
                ? array_values(array_unique(array_map('intval', (array) ($data['invitee_ids'] ?? []))))
                : [],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'instructions' => $this->instructions,
            'visibility' => $this->visibility,
            'is_discoverable' => $this->isDiscoverable,
            'voting_method' => $this->votingMethod,
            'option_mode' => $this->optionMode,
            'require_option_approval' => $this->requireOptionApproval,
            'approval_selection_limit' => $this->approvalSelectionLimit,
            'max_participants' => $this->maxParticipants,
            'timezone' => $this->timezone,
            'options_open_at' => $this->schedule->optionsOpenAt,
            'options_close_at' => $this->schedule->optionsCloseAt,
            'voting_open_at' => $this->schedule->votingOpenAt,
            'voting_close_at' => $this->schedule->votingCloseAt,
            'publish_results_automatically' => $this->publishResultsAutomatically,
            'allow_ballot_edits' => $this->allowBallotEdits,
            'allow_participant_option_edits' => $this->allowParticipantOptionEdits,
            'show_option_submitter_names' => $this->showOptionSubmitterNames,
            'anonymous_results' => $this->anonymousResults,
        ];
    }

    private static function toUtc(string $value, string $timezone): CarbonImmutable
    {
        return CarbonImmutable::parse($value, $timezone)->utc();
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
