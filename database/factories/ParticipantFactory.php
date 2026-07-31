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
    /**
     * Every participant created today belongs to an account, so that is the
     * default state. The legacy anonymous shape is available explicitly.
     */
    public function definition(): array
    {
        return [
            'poll_id' => Poll::factory(),
            'user_id' => User::factory(),
            'guest_token_hash' => null,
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

    /**
     * A participant of the shape written before taking part required an account:
     * no user, identified only by the hash of a browser cookie.
     *
     * The application can no longer produce one of these, so this state exists so
     * that tests can prove historical rows stay readable and keep counting.
     */
    public function legacyGuest(): static
    {
        return $this->state([
            'user_id' => null,
            'guest_token_hash' => hash('sha256', Str::random(43)),
        ]);
    }
}
