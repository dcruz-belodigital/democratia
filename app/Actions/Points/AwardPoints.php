<?php

declare(strict_types=1);

namespace App\Actions\Points;

use App\Enums\PointRule;
use App\Models\PointTransaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use InvalidArgumentException;
use Illuminate\Support\Facades\DB;

/**
 * The only way points are ever credited.
 *
 * Three properties, each of which the points rules depend on:
 *
 *  1. Idempotent. The idempotency key is derived from the rule and its subject, so
 *     awarding the same thing twice writes one row. The guarantee comes from the
 *     unique index, not from the SELECT below — that check only avoids a pointless
 *     insert; correctness under concurrency comes from catching the violation.
 *
 *  2. Capped. A rule's daily ceiling is checked against what the account has
 *     already been credited today for that rule's cap group. Exceeding it means no
 *     transaction, not a partial one: a 3-point ballot award with 2 points of
 *     allowance left is skipped rather than reduced, because a half-credited rule
 *     is impossible to explain on a help page.
 *
 *  3. Transactional. The ledger row and the cached balance move together, so the
 *     cache cannot drift from the ledger even if the process dies mid-award.
 */
class AwardPoints
{
    /**
     * Credits the rule to the user, or returns null if it was already credited or
     * the daily cap is reached.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function handle(
        User $user,
        PointRule $rule,
        ?Model $subject = null,
        array $metadata = [],
        ?int $points = null,
    ): ?PointTransaction {
        /*
         * Most rules are worth a fixed amount, taken from the rule. Two are worth what
         * their subject says — an achievement's definition, a daily reward's cycle day
         * — so those pass an explicit amount. Passing one for a fixed rule, or omitting
         * one for a variable rule, is a programming error rather than a runtime
         * condition, so it fails loudly.
         */
        if ($rule->hasVariablePoints() === ($points === null)) {
            throw new InvalidArgumentException(
                $rule->hasVariablePoints()
                    ? "Rule [{$rule->value}] carries its value on the award and needs an explicit amount."
                    : "Rule [{$rule->value}] has a fixed value and must not be given one."
            );
        }

        $amount = $points ?? $rule->points();
        $key = PointTransaction::keyFor($rule, $user, $subject);

        if (PointTransaction::where('idempotency_key', $key)->exists()) {
            return null;
        }

        if ($this->wouldExceedDailyCap($user, $rule, $amount)) {
            return null;
        }

        try {
            return DB::transaction(function () use ($user, $rule, $subject, $metadata, $key, $amount): PointTransaction {
                $transaction = new PointTransaction([
                    'user_id' => $user->getKey(),
                    'rule' => $rule,
                    'points' => $amount,
                    'idempotency_key' => $key,
                    'metadata' => $metadata === [] ? null : $metadata,
                ]);

                if ($subject !== null) {
                    $transaction->subject()->associate($subject);
                }

                $transaction->save();

                $this->addToBalance($user, $amount);

                return $transaction;
            });
        } catch (UniqueConstraintViolationException) {
            // Another process credited the same thing first. That is the correct
            // outcome, not a failure: the award exists exactly once.
            return null;
        }
    }

    /**
     * Whether crediting this rule now would take the account past the rule's daily
     * allowance.
     *
     * Reversals are counted, so points taken back the same day free the allowance
     * again — otherwise an award that turned out to be invalid would still consume
     * a person's budget for the day.
     */
    private function wouldExceedDailyCap(User $user, PointRule $rule, int $amount): bool
    {
        $cap = $rule->dailyCap();

        if ($cap === null) {
            return false;
        }

        $awardedToday = (int) PointTransaction::query()
            ->whereBelongsTo($user)
            ->forRules(...$rule->capGroup())
            ->awardedOn(CarbonImmutable::now())
            ->sum('points');

        return $awardedToday + $amount > $cap;
    }

    /**
     * Moves the cached balance with a single atomic increment rather than a read
     * and a write, so concurrent awards to one account cannot lose each other.
     */
    private function addToBalance(User $user, int $points): void
    {
        User::whereKey($user->getKey())->increment('points_balance', $points);

        $user->setAttribute('points_balance', (int) $user->points_balance + $points);
        $user->syncOriginalAttribute('points_balance');
    }
}
