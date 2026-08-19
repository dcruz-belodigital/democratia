<?php

declare(strict_types=1);

namespace App\Queries\Platform;

use App\Enums\PollStatus;
use App\Enums\UserRole;
use App\Models\Ballot;
use App\Models\Participant;
use App\Models\Poll;
use App\Models\User;

/**
 * Platform-wide counts for the administration overview.
 *
 * Deliberately limited to counts. Nothing here reads ballot_preferences or
 * ballot_selections, so the overview cannot become a way to learn a result early.
 */
final class PlatformOverview
{
    /**
     * @return array{
     *     users: array{total: int, admins: int, unverified: int},
     *     polls: array{total: int, by_status: array<string, int>},
     *     participation: array{participants: int, legacy_guests: int, ballots: int}
     * }
     */
    public function summary(): array
    {
        return [
            'users' => [
                'total' => User::count(),
                'admins' => User::query()->withRole(UserRole::Admin)->count(),
                'unverified' => User::whereNull('email_verified_at')->count(),
            ],
            'polls' => [
                // Archived polls are counted. This page is the platform's instrument
                // panel, and a total that silently falls when a member tidies their
                // dashboard would make the one screen whose job is to state what
                // exists the one screen that understates it.
                'total' => Poll::withTrashed()->count(),
                'archived' => Poll::onlyTrashed()->count(),
                'by_status' => $this->pollsByStatus(),
            ],
            'participation' => [
                'participants' => Participant::count(),
                'legacy_guests' => Participant::whereNull('user_id')->count(),
                'ballots' => Ballot::count(),
            ],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function pollsByStatus(): array
    {
        $counts = Poll::withTrashed()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $byStatus = [];

        foreach (PollStatus::cases() as $status) {
            $byStatus[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return $byStatus;
    }
}
