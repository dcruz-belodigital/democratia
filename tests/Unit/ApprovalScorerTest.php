<?php

declare(strict_types=1);

use App\Data\Scoring\ApprovalBallot;
use App\Data\Scoring\Scoreboard;
use App\Scoring\ApprovalScorer;

/**
 * @param  array<int, int>  $optionIds
 * @param  array<int, array<int, int>>  $ballots  each a list of approved option ids
 */
function approval(array $optionIds, array $ballots): Scoreboard
{
    return (new ApprovalScorer)->score(
        $optionIds,
        array_map(
            fn (array $selections, int $index): ApprovalBallot => new ApprovalBallot($index + 1, $selections),
            $ballots,
            array_keys($ballots),
        ),
    );
}

it('gives one point per selection', function () {
    $board = approval([10, 20, 30], [
        [10, 20],
        [10],
        [10, 30],
    ]);

    expect($board->entryFor(10)->score)->toBe(3)
        ->and($board->entryFor(20)->score)->toBe(1)
        ->and($board->entryFor(30)->score)->toBe(1)
        ->and($board->winnerOptionIds)->toBe([10]);
});

it('reports the share of ballots that approved an option', function () {
    $board = approval([10, 20], [
        [10],
        [10],
        [20],
        [20],
    ]);

    expect($board->entryFor(10)->shareOfBallots(4))->toBe(50.0)
        ->and($board->entryFor(20)->shareOfBallots(4))->toBe(50.0);
});

it('counts a repeated selection only once', function () {
    $board = approval([10, 20], [
        [10, 10, 20],
    ]);

    expect($board->entryFor(10)->score)->toBe(1);
});

it('ignores selections for options outside the poll', function () {
    $board = approval([10, 20], [
        [10, 999],
    ]);

    expect($board->entries)->toHaveCount(2)
        ->and($board->entryFor(10)->score)->toBe(1);
});

it('reports equal approvals as a tie rather than separating them', function () {
    $board = approval([10, 20, 30], [
        [10, 20],
        [10, 20],
        [30],
    ]);

    expect($board->winnerOptionIds)->toHaveCount(2)
        ->and($board->isTiedAtTheTop())->toBeTrue()
        ->and($board->entryFor(10)->position)->toBe(1)
        ->and($board->entryFor(20)->position)->toBe(1)
        ->and($board->entryFor(30)->position)->toBe(3);
});

it('does not use submission order as a hidden tie breaker', function () {
    $early = approval([10, 20], [[10], [20]]);
    $late = approval([10, 20], [[20], [10]]);

    expect($early->winnerOptionIds)->toBe($late->winnerOptionIds)
        ->and($early->isTiedAtTheTop())->toBeTrue();
});

it('has no winner without ballots', function () {
    expect(approval([10, 20], [])->hasWinner())->toBeFalse();
});
