<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Ballot;
use App\Models\Participant;
use App\Models\Poll;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ballot>
 */
class BallotFactory extends Factory
{
    public function definition(): array
    {
        return [
            'poll_id' => Poll::factory(),
            'participant_id' => Participant::factory(),
            'submitted_at' => CarbonImmutable::now(),
        ];
    }

    public function forParticipant(Participant $participant): static
    {
        return $this->state([
            'participant_id' => $participant->getKey(),
            'poll_id' => $participant->poll_id,
        ]);
    }
}
