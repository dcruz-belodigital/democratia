<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Participant;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PollOption>
 */
class PollOptionFactory extends Factory
{
    public function definition(): array
    {
        $subject = Str::of($this->faker->unique()->sentence(3))->rtrim('.')->toString();

        return [
            'poll_id' => Poll::factory(),
            'submitted_by_user_id' => null,
            'participant_id' => null,
            'submitted_by_name' => $this->faker->name(),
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

    public function submittedByUser(User $user): static
    {
        return $this->state([
            'submitted_by_user_id' => $user->getKey(),
            'submitted_by_name' => $user->name,
        ]);
    }

    public function submittedByParticipant(Participant $participant): static
    {
        return $this->state([
            'participant_id' => $participant->getKey(),
            'submitted_by_user_id' => $participant->user_id,
            'submitted_by_name' => $participant->display_name,
            'poll_id' => $participant->poll_id,
        ]);
    }

    public function atPosition(int $position): static
    {
        return $this->state(['position' => $position]);
    }
}
