<?php

declare(strict_types=1);

use App\Data\Scoring\RankedBallot;
use App\Data\Scoring\Scoreboard;
use App\Scoring\BordaCountScorer;

/**
 * @param  array<int, int>  $optionIds
 * @param  array<int, array<int, int>>  $ballots  each an option id => rank map
 */
function borda(array $optionIds, array $ballots): Scoreboard
{
    return (new BordaCountScorer)->score(
        $optionIds,
        array_map(
            fn (array $ranks, int $index): RankedBallot => new RankedBallot($index + 1, $ranks),
            $ballots,
            array_keys($ballots),
        ),
    );
}

it('awards n-1 points for first place down to none for last', function () {
    $board = borda([10, 20, 30], [
        [10 => 1, 20 => 2, 30 => 3],
    ]);

    expect($board->entryFor(10)->score)->toBe(2)
        ->and($board->entryFor(20)->score)->toBe(1)
        ->and($board->entryFor(30)->score)->toBe(0);
});

it('totals points across every ballot', function () {
    $board = borda([10, 20, 30], [
        [10 => 1, 20 => 2, 30 => 3],
        [10 => 1, 30 => 2, 20 => 3],
        [20 => 1, 10 => 2, 30 => 3],
    ]);

    expect($board->entryFor(10)->score)->toBe(5)
        ->and($board->entryFor(20)->score)->toBe(3)
        ->and($board->entryFor(30)->score)->toBe(1)
        ->and($board->winnerOptionIds)->toBe([10])
        ->and($board->isTiedAtTheTop())->toBeFalse()
        ->and($board->ballotCount)->toBe(3);
});

it('records how many ballots placed each option at each position', function () {
    $board = borda([10, 20], [
        [10 => 1, 20 => 2],
        [10 => 1, 20 => 2],
        [20 => 1, 10 => 2],
    ]);

    expect($board->entryFor(10)->positionCounts)->toBe([1 => 2, 2 => 1])
        ->and($board->entryFor(20)->positionCounts)->toBe([1 => 1, 2 => 2])
        ->and($board->entryFor(10)->firstPlaces())->toBe(2);
});

it('breaks a level score by counting first places', function () {
    // 10 and 20 both total 6 points, but 10 was ranked first three times to
    // 20's two, so the first-place count separates them.
    $board = borda([10, 20, 30], [
        [10 => 1, 20 => 2, 30 => 3],
        [10 => 1, 30 => 2, 20 => 3],
        [10 => 1, 20 => 2, 30 => 3],
        [20 => 1, 30 => 2, 10 => 3],
        [20 => 1, 30 => 2, 10 => 3],
    ]);

    expect($board->entryFor(10)->score)->toBe(6)
        ->and($board->entryFor(20)->score)->toBe(6)
        ->and($board->entryFor(30)->score)->toBe(3)
        ->and($board->entryFor(10)->firstPlaces())->toBe(3)
        ->and($board->entryFor(20)->firstPlaces())->toBe(2)
        ->and($board->winnerOptionIds)->toBe([10])
        ->and($board->entryFor(10)->position)->toBe(1)
        ->and($board->entryFor(20)->position)->toBe(2)
        ->and($board->entryFor(30)->position)->toBe(3)
        ->and($board->entryFor(10)->tied)->toBeFalse()
        ->and($board->isTiedAtTheTop())->toBeFalse();
});

it('reports a genuine tie instead of resolving it', function () {
    $board = borda([10, 20], [
        [10 => 1, 20 => 2],
        [20 => 1, 10 => 2],
    ]);

    expect($board->entryFor(10)->score)->toBe($board->entryFor(20)->score)
        ->and($board->entryFor(10)->positionCounts)->toBe($board->entryFor(20)->positionCounts)
        ->and($board->winnerOptionIds)->toHaveCount(2)
        ->and($board->isTiedAtTheTop())->toBeTrue()
        ->and($board->entryFor(10)->tied)->toBeTrue()
        ->and($board->entryFor(20)->tied)->toBeTrue()
        ->and($board->entryFor(10)->position)->toBe(1)
        ->and($board->entryFor(20)->position)->toBe(1);
});

it('records which position separated two otherwise level options', function () {
    $board = borda([10, 20, 30], [
        [10 => 1, 20 => 2, 30 => 3],
        [10 => 1, 30 => 2, 20 => 3],
        [10 => 1, 20 => 2, 30 => 3],
        [20 => 1, 30 => 2, 10 => 3],
        [20 => 1, 30 => 2, 10 => 3],
    ]);

    // 10 is level with 20 on points and was separated at first place; 20 beats
    // 30 outright, so nothing had to separate them.
    expect($board->entryFor(10)->separatedAtPosition)->toBe(1)
        ->and($board->entryFor(20)->separatedAtPosition)->toBeNull();
});

it('does not use submission order as a hidden tie breaker', function () {
    $early = borda([10, 20], [[10 => 1, 20 => 2], [20 => 1, 10 => 2]]);
    $late = borda([10, 20], [[20 => 1, 10 => 2], [10 => 1, 20 => 2]]);

    expect($early->winnerOptionIds)->toBe($late->winnerOptionIds)
        ->and($early->isTiedAtTheTop())->toBeTrue();
});

it('has no winner when nobody voted', function () {
    $board = borda([10, 20], []);

    expect($board->hasWinner())->toBeFalse()
        ->and($board->winnerOptionIds)->toBe([])
        ->and($board->ballotCount)->toBe(0);
});

it('ignores ranks for options that do not belong to the poll', function () {
    $board = borda([10, 20], [
        [10 => 1, 20 => 2, 999 => 1],
    ]);

    expect($board->entries)->toHaveCount(2)
        ->and($board->entryFor(999))->toBeNull();
});

it('produces a reproducible order for options that cannot be separated', function () {
    $first = borda([30, 10, 20], []);
    $second = borda([20, 30, 10], []);

    expect(array_map(fn ($entry) => $entry->optionId, $first->entries))
        ->toBe(array_map(fn ($entry) => $entry->optionId, $second->entries));
});
