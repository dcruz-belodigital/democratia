<?php

declare(strict_types=1);

namespace App\Queries\Rankings;

use App\Models\Ballot;
use App\Models\Poll;
use Illuminate\Support\Facades\DB;

/**
 * The small participation summary shown beside a leaderboard row: how many ballots
 * an account has cast, and how many polls it has run.
 *
 * Loaded for a whole page of accounts in two grouped queries rather than two per
 * row, which is the difference between a constant cost and one that grows with the
 * page size.
 *
 * Both counts are deliberately coarse. They give a total a shape — a high score
 * from voting reads differently from one earned by organising — without disclosing
 * *which* polls anybody took part in, which would turn a leaderboard into a record
 * of individual behaviour.
 */
final class RankingParticipation
{
    /**
     * @param  array<int, int>  $userIds
     * @return array<int, array{ballots: int, polls: int}>
     */
    public function for(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        $ballots = Ballot::query()
            ->join('participants', 'participants.id', '=', 'ballots.participant_id')
            ->whereIn('participants.user_id', $userIds)
            ->groupBy('participants.user_id')
            ->pluck(DB::raw('COUNT(*) as total'), 'participants.user_id');

        /*
         * Drafts are excluded: a poll nobody has seen is not a contribution.
         *
         * Archived ones are not. This number is public and it is a statement about
         * what somebody has done, not about what you can go and open — and an
         * administrator archiving a poll must not quietly lower its owner's standing
         * on a leaderboard neither of them was looking at.
         */
        $polls = Poll::withTrashed()
            ->whereIn('owner_id', $userIds)
            ->participantVisible()
            ->groupBy('owner_id')
            ->pluck(DB::raw('COUNT(*) as total'), 'owner_id');

        $summary = [];

        foreach ($userIds as $userId) {
            $summary[$userId] = [
                'ballots' => (int) ($ballots[$userId] ?? 0),
                'polls' => (int) ($polls[$userId] ?? 0),
            ];
        }

        return $summary;
    }
}
