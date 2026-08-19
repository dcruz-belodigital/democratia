<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PollOptionMode;
use App\Enums\PollStatus;
use App\Enums\PollVisibility;
use App\Enums\VotingMethod;
use App\Models\Poll;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Poll>
 */
class PollFactory extends Factory
{
    public function definition(): array
    {
        $optionsOpenAt = CarbonImmutable::now()->subDay();

        return [
            'public_id' => Poll::generatePublicId(),
            'owner_id' => User::factory(),
            'title' => Str::of($this->faker->unique()->sentence(4))->rtrim('.')->toString(),
            'description' => $this->faker->paragraph(),
            'instructions' => null,
            'visibility' => PollVisibility::Public,
            'status' => PollStatus::Draft,
            'option_mode' => PollOptionMode::OwnerOnly,
            'voting_method' => VotingMethod::Ranking,
            'approval_selection_limit' => null,
            'max_participants' => null,
            'timezone' => 'Europe/Lisbon',
            'options_open_at' => $optionsOpenAt,
            'options_close_at' => $optionsOpenAt->addDays(3),
            'voting_open_at' => $optionsOpenAt->addDays(3),
            'voting_close_at' => $optionsOpenAt->addDays(7),
            'publish_results_automatically' => true,
            'allow_ballot_edits' => true,
            'allow_participant_option_edits' => true,
            'show_option_submitter_names' => true,
            'anonymous_results' => true,
        ];
    }

    public function forOwner(User $owner): static
    {
        return $this->state(['owner_id' => $owner->getKey()]);
    }

    public function publicVisibility(): static
    {
        return $this->state(['visibility' => PollVisibility::Public]);
    }

    public function privateVisibility(): static
    {
        return $this->state(['visibility' => PollVisibility::Private]);
    }

    public function ranking(): static
    {
        return $this->state([
            'voting_method' => VotingMethod::Ranking,
            'approval_selection_limit' => null,
        ]);
    }

    public function approval(int $selectionLimit = 2): static
    {
        return $this->state([
            'voting_method' => VotingMethod::Approval,
            'approval_selection_limit' => $selectionLimit,
        ]);
    }

    public function openToParticipants(): static
    {
        return $this->state(['option_mode' => PollOptionMode::OpenToParticipants]);
    }

    public function draft(): static
    {
        return $this->state(['status' => PollStatus::Draft, 'published_at' => null]);
    }

    /**
     * Collecting options right now, with voting still comfortably ahead.
     */
    public function collectingOptions(): static
    {
        return $this->state(function (): array {
            $now = CarbonImmutable::now();

            return [
                'status' => PollStatus::CollectingOptions,
                'published_at' => $now->subHour(),
                'options_open_at' => $now->subHour(),
                'options_close_at' => $now->addDays(2),
                'voting_open_at' => $now->addDays(2),
                'voting_close_at' => $now->addDays(5),
            ];
        });
    }

    /**
     * Voting is open right now.
     */
    public function voting(): static
    {
        return $this->state(function (): array {
            $now = CarbonImmutable::now();

            return [
                'status' => PollStatus::Voting,
                'published_at' => $now->subDays(3),
                'options_open_at' => $now->subDays(3),
                'options_close_at' => $now->subHour(),
                'voting_open_at' => $now->subHour(),
                'voting_close_at' => $now->addDays(2),
            ];
        });
    }

    /**
     * Voting has finished and results are being withheld.
     */
    public function closed(): static
    {
        return $this->state(function (): array {
            $now = CarbonImmutable::now();

            return [
                'status' => PollStatus::Closed,
                'publish_results_automatically' => false,
                'published_at' => $now->subDays(5),
                'options_open_at' => $now->subDays(5),
                'options_close_at' => $now->subDays(3),
                'voting_open_at' => $now->subDays(3),
                'voting_close_at' => $now->subHour(),
            ];
        });
    }

    public function resultsPublished(): static
    {
        return $this->closed()->state(fn (): array => [
            'status' => PollStatus::ResultsPublished,
            'results_published_at' => CarbonImmutable::now()->subMinutes(30),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state([
            'status' => PollStatus::Cancelled,
            'cancelled_at' => CarbonImmutable::now(),
        ]);
    }

    /**
     * Archived, and therefore hidden by the model's global scope. Composes with the
     * phase states — `->closed()->archived()` is the ordinary case.
     */
    public function archived(): static
    {
        return $this->state(['archived_at' => CarbonImmutable::now()]);
    }

    public function manualResultPublication(): static
    {
        return $this->state(['publish_results_automatically' => false]);
    }

    public function withoutBallotEdits(): static
    {
        return $this->state(['allow_ballot_edits' => false]);
    }

    public function identifiedResults(): static
    {
        return $this->state(['anonymous_results' => false]);
    }
}
