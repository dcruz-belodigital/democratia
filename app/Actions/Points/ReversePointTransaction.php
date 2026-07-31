<?php

declare(strict_types=1);

namespace App\Actions\Points;

use App\Enums\PointRule;
use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Takes points back when the action they rewarded stops being valid — a poll
 * cancelled after publication, an option withdrawn before voting, a ballot
 * invalidated by an administrator.
 *
 * Never by deleting. A deleted row leaves a balance that no longer adds up and an
 * account holder with no way to find out why their total dropped. Instead a second
 * row is written with the negated amount and a reference to the original, so the
 * balance is still the sum of the ledger and the history still explains itself.
 *
 * Reversing is idempotent for the same reason awarding is: the reversal's own
 * idempotency key is derived from the transaction it cancels, so a retried job
 * cannot double-debit.
 */
class ReversePointTransaction
{
    /**
     * @param  array<string, mixed>  $metadata  why, for the audit trail — never shown publicly
     */
    public function handle(PointTransaction $original, array $metadata = []): ?PointTransaction
    {
        if ($original->isReversal()) {
            return null;
        }

        $key = 'reversal:'.$original->getKey();

        if (PointTransaction::where('idempotency_key', $key)->exists()) {
            return null;
        }

        try {
            return DB::transaction(function () use ($original, $metadata, $key): PointTransaction {
                $reversal = new PointTransaction([
                    'user_id' => $original->user_id,
                    'rule' => $original->rule,
                    'points' => -$original->points,
                    'subject_type' => $original->subject_type,
                    'subject_id' => $original->subject_id,
                    'idempotency_key' => $key,
                    'reversal_of_id' => $original->getKey(),
                    'metadata' => $metadata === [] ? null : $metadata,
                ]);

                $reversal->save();

                User::whereKey($original->user_id)->decrement('points_balance', $original->points);

                return $reversal;
            });
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }

    /**
     * Reverses every outstanding award of a rule about a given subject — every
     * ballot award for a poll that was cancelled, say. Awards already reversed are
     * skipped, so this is safe to run more than once.
     *
     * @return int how many awards were reversed
     */
    public function forSubject(PointRule $rule, Model $subject, array $metadata = []): int
    {
        $reversed = 0;

        PointTransaction::query()
            ->awards()
            ->where('rule', $rule->value)
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->whereDoesntHave('reversals')
            ->each(function (PointTransaction $award) use ($metadata, &$reversed): void {
                if ($this->handle($award, $metadata) !== null) {
                    $reversed++;
                }
            });

        return $reversed;
    }
}
