<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PollOptionStatus;
use App\Models\Participant;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PollOption>
 */
class PollOptionFactory extends Factory
{
    /**
     * `submitted_by_name` is left null, matching what the application writes
     * today: attribution is read through `submitted_by_user_id`.
     */
    public function definition(): array
    {
        $subject = Str::of($this->faker->unique()->sentence(3))->rtrim('.')->toString();

        return [
            'poll_id' => Poll::factory(),
            'submitted_by_user_id' => null,
            'participant_id' => null,
            'submitted_by_name' => null,
            'subject' => $subject,
            'normalized_subject' => PollOption::normalizeSubject($subject),
            'description' => $this->faker->paragraph(),
            'position' => 0,
        ];
    }

    public function forPoll(Poll $poll): static
    {
        return $this->state(['poll_id' => $poll->getKey()]);
    }

    public function withSubject(string $subject): static
    {
        return $this->state([
            'subject' => $subject,
            'normalized_subject' => PollOption::normalizeSubject($subject),
        ]);
    }

    public function withoutDescription(): static
    {
        return $this->state(['description' => null]);
    }

    public function submittedByUser(User $user): static
    {
        return $this->state(['submitted_by_user_id' => $user->getKey()]);
    }

    public function submittedByParticipant(Participant $participant): static
    {
        return $this->state([
            'participant_id' => $participant->getKey(),
            'submitted_by_user_id' => $participant->user_id,
            'poll_id' => $participant->poll_id,
        ]);
    }

    /**
     * An option of the shape written before attribution came from an account:
     * a name snapshot and no linked user. Used to prove that historical rows are
     * still credited correctly.
     */
    public function withLegacyAttribution(string $name): static
    {
        return $this->state([
            'submitted_by_user_id' => null,
            'participant_id' => null,
            'submitted_by_name' => $name,
        ]);
    }

    public function pending(): static
    {
        return $this->state(['status' => PollOptionStatus::Pending]);
    }

    public function rejected(?string $reason = null): static
    {
        return $this->state([
            'status' => PollOptionStatus::Rejected,
            'reviewed_at' => CarbonImmutable::now(),
            'rejection_reason' => $reason,
        ]);
    }

    public function atPosition(int $position): static
    {
        return $this->state(['position' => $position]);
    }
}
