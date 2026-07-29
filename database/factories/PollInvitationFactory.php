<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PollInvitationStatus;
use App\Models\Poll;
use App\Models\PollInvitation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PollInvitation>
 */
class PollInvitationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'poll_id' => Poll::factory(),
            'user_id' => User::factory(),
            'status' => PollInvitationStatus::Pending,
            'invited_at' => CarbonImmutable::now(),
        ];
    }

    public function accepted(): static
    {
        return $this->state([
            'status' => PollInvitationStatus::Accepted,
            'accepted_at' => CarbonImmutable::now(),
        ]);
    }

    public function revoked(): static
    {
        return $this->state([
            'status' => PollInvitationStatus::Revoked,
            'revoked_at' => CarbonImmutable::now(),
        ]);
    }
}
