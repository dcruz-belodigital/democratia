<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Participant;
use App\Models\Poll;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Participant>
 */
class ParticipantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'poll_id' => Poll::factory(),
            'user_id' => null,
            'guest_token_hash' => Participant::hashGuestToken(Str::random(43)),
            'display_name' => $this->faker->name(),
            'first_seen_at' => CarbonImmutable::now(),
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state([
            'user_id' => $user->getKey(),
            'guest_token_hash' => null,
            'display_name' => $user->name,
        ]);
    }

    public function forPoll(Poll $poll): static
    {
        return $this->state(['poll_id' => $poll->getKey()]);
    }

    public function guestWithToken(string $token): static
    {
        return $this->state([
            'user_id' => null,
            'guest_token_hash' => Participant::hashGuestToken($token),
        ]);
    }
}
