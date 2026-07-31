<?php

declare(strict_types=1);

namespace App\DailyRewards;

/**
 * What a daily reward is worth on a given day of a streak.
 *
 * The schedule is the simplified variant the brief permits, chosen because it is the
 * one a person can hold in their head:
 *
 *   days 1–4    1 point
 *   day 5       5 points
 *   days 6–9    2 points
 *   day 10      10 points
 *   days 11–29  3 points
 *   day 30      30 points
 *
 * **It repeats after day 30 and never grows.** A streak keeps counting up — day 47 is
 * still day 47 to the reader — but the *reward* is taken from where that lands in a
 * repeating 30-day cycle, so day 31 pays like day 1 and day 60 pays like day 30. This
 * is the whole anti-inflation mechanism: without it, a streak long enough would
 * eventually out-earn every other way of participating.
 *
 * The arithmetic worth stating: a perfect 30-day run pays 114 points — 4+5+8+10+57+30
 * across the six bands above — and every subsequent cycle the same. Organising a
 * handful of real polls over that month earns more, which is the intended ordering:
 * turning up should be worth something, but never more than taking part.
 */
final class RewardSchedule
{
    /**
     * The length of the repeating cycle. A streak beyond this wraps rather than climbs.
     */
    public const CYCLE_LENGTH = 30;

    /**
     * Where a streak day falls in the cycle — always 1…30.
     */
    public function cycleDay(int $streakDay): int
    {
        $day = max(1, $streakDay);

        // `% 30` maps day 30 to 0, which is the one case worth handling explicitly:
        // day 30 is the milestone, not the start of the next cycle.
        $position = $day % self::CYCLE_LENGTH;

        return $position === 0 ? self::CYCLE_LENGTH : $position;
    }

    /**
     * What the given streak day pays.
     */
    public function pointsFor(int $streakDay): int
    {
        return $this->pointsForCycleDay($this->cycleDay($streakDay));
    }

    public function pointsForCycleDay(int $cycleDay): int
    {
        return match (true) {
            $cycleDay === 30 => 30,
            $cycleDay === 10 => 10,
            $cycleDay === 5 => 5,
            $cycleDay >= 11 => 3,
            $cycleDay >= 6 => 2,
            default => 1,
        };
    }

    /**
     * The next cycle day that pays more than the ordinary rate, and what it pays.
     *
     * Used to tell somebody what they are working towards, which is the only honest
     * form of encouragement here: it is a real, fixed, knowable number rather than a
     * hint that something better might happen.
     *
     * @return array{day: int, points: int}|null
     */
    public function nextMilestone(int $streakDay): ?array
    {
        $cycleDay = $this->cycleDay($streakDay);

        foreach ([5, 10, 30] as $milestone) {
            if ($cycleDay < $milestone) {
                return [
                    // Expressed as a streak day, so it lines up with what the reader
                    // sees rather than with the cycle's internal numbering.
                    'day' => $streakDay + ($milestone - $cycleDay),
                    'points' => $this->pointsForCycleDay($milestone),
                ];
            }
        }

        // Past day 30 of this cycle: the next milestone is day 5 of the next one.
        return [
            'day' => $streakDay + (self::CYCLE_LENGTH - $cycleDay) + 5,
            'points' => $this->pointsForCycleDay(5),
        ];
    }

    /**
     * The whole schedule, for the documentation and the interface.
     *
     * @return array<int, array{from: int, to: int, points: int}>
     */
    public function summary(): array
    {
        return [
            ['from' => 1, 'to' => 4, 'points' => 1],
            ['from' => 5, 'to' => 5, 'points' => 5],
            ['from' => 6, 'to' => 9, 'points' => 2],
            ['from' => 10, 'to' => 10, 'points' => 10],
            ['from' => 11, 'to' => 29, 'points' => 3],
            ['from' => 30, 'to' => 30, 'points' => 30],
        ];
    }
}
