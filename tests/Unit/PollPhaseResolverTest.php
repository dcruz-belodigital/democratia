<?php

declare(strict_types=1);

use App\Data\PollSchedule;
use App\Enums\PollStatus;
use App\Support\PollPhaseResolver;
use Carbon\CarbonImmutable;

function phaseSchedule(): PollSchedule
{
    $base = CarbonImmutable::parse('2026-03-01 09:00:00', 'UTC');

    return new PollSchedule(
        optionsOpenAt: $base,
        optionsCloseAt: $base->addDays(2),
        votingOpenAt: $base->addDays(3),
        votingCloseAt: $base->addDays(5),
    );
}

function resolvePhase(
    PollStatus $status,
    string $at,
    bool $hasEnoughOptions = true,
    bool $autoPublish = false,
): PollStatus {
    return (new PollPhaseResolver)->resolve(
        $status,
        phaseSchedule(),
        $hasEnoughOptions,
        $autoPublish,
        CarbonImmutable::parse($at, 'UTC'),
    );
}

it('never advances a draft on its own', function () {
    expect(resolvePhase(PollStatus::Draft, '2026-03-10 09:00:00'))->toBe(PollStatus::Draft);
});

it('never advances a cancelled poll', function () {
    expect(resolvePhase(PollStatus::Cancelled, '2026-03-10 09:00:00'))->toBe(PollStatus::Cancelled);
});

it('never moves published results back', function () {
    expect(resolvePhase(PollStatus::ResultsPublished, '2026-03-10 09:00:00'))->toBe(PollStatus::ResultsPublished);
});

it('keeps collecting options before voting opens', function () {
    expect(resolvePhase(PollStatus::CollectingOptions, '2026-03-02 09:00:00'))
        ->toBe(PollStatus::CollectingOptions);
});

it('opens voting once the voting window is reached', function () {
    expect(resolvePhase(PollStatus::CollectingOptions, '2026-03-04 09:00:00'))->toBe(PollStatus::Voting);
});

it('refuses to open voting without enough options', function () {
    expect(resolvePhase(PollStatus::CollectingOptions, '2026-03-04 09:00:00', hasEnoughOptions: false))
        ->toBe(PollStatus::CollectingOptions);
});

it('closes a poll whose voting window elapsed while still collecting options', function () {
    expect(resolvePhase(PollStatus::CollectingOptions, '2026-03-07 09:00:00', hasEnoughOptions: false))
        ->toBe(PollStatus::Closed);
});

it('closes voting when the deadline passes', function () {
    expect(resolvePhase(PollStatus::Voting, '2026-03-06 09:00:00'))->toBe(PollStatus::Closed);
});

it('publishes results automatically when configured', function () {
    expect(resolvePhase(PollStatus::Voting, '2026-03-06 09:00:00', autoPublish: true))
        ->toBe(PollStatus::ResultsPublished);
});

it('publishes a closed poll waiting on automatic publication', function () {
    expect(resolvePhase(PollStatus::Closed, '2026-03-06 09:00:00', autoPublish: true))
        ->toBe(PollStatus::ResultsPublished);
});

it('leaves a closed poll alone when publication is manual', function () {
    expect(resolvePhase(PollStatus::Closed, '2026-03-06 09:00:00'))->toBe(PollStatus::Closed);
});

it('holds voting open right up to the deadline', function () {
    expect(resolvePhase(PollStatus::Voting, '2026-03-06 08:59:59'))->toBe(PollStatus::Voting);
});

it('reports the next deadline for each phase', function () {
    $resolver = new PollPhaseResolver;
    $schedule = phaseSchedule();

    expect($resolver->nextDeadline(PollStatus::CollectingOptions, $schedule, CarbonImmutable::parse('2026-03-01 10:00:00')))
        ->toEqual($schedule->optionsCloseAt)
        ->and($resolver->nextDeadline(PollStatus::CollectingOptions, $schedule, CarbonImmutable::parse('2026-03-03 10:00:00')))
        ->toEqual($schedule->votingOpenAt)
        ->and($resolver->nextDeadline(PollStatus::Voting, $schedule, CarbonImmutable::parse('2026-03-04 10:00:00')))
        ->toEqual($schedule->votingCloseAt)
        ->and($resolver->nextDeadline(PollStatus::Draft, $schedule, CarbonImmutable::parse('2026-03-04 10:00:00')))
        ->toBeNull();
});

it('validates schedule chronology', function () {
    $base = CarbonImmutable::parse('2026-03-01 09:00:00', 'UTC');

    expect(phaseSchedule()->isChronological())->toBeTrue()
        ->and((new PollSchedule($base, $base, $base, $base))->isChronological())->toBeFalse()
        ->and((new PollSchedule($base->addDay(), $base, $base->addDays(2), $base->addDays(3)))->isChronological())
        ->toBeFalse();
});

it('only allows the transitions the lifecycle defines', function () {
    expect(PollStatus::Draft->canTransitionTo(PollStatus::CollectingOptions))->toBeTrue()
        ->and(PollStatus::Draft->canTransitionTo(PollStatus::Voting))->toBeFalse()
        ->and(PollStatus::Voting->canTransitionTo(PollStatus::CollectingOptions))->toBeFalse()
        ->and(PollStatus::Closed->canTransitionTo(PollStatus::ResultsPublished))->toBeTrue()
        ->and(PollStatus::ResultsPublished->canTransitionTo(PollStatus::Closed))->toBeTrue()
        ->and(PollStatus::Cancelled->allowedTransitions())->toBe([]);
});
