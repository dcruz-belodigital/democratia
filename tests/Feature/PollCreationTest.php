<?php

declare(strict_types=1);

use App\Enums\PollOptionMode;
use App\Enums\PollStatus;
use App\Enums\PollVisibility;
use App\Enums\VotingMethod;
use App\Models\Poll;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

it('lets an authenticated user create a poll, saved first as a draft', function () {
    $user = verifiedUser();

    $this->actingAs($user)
        ->post(route('polls.store'), pollPayload())
        ->assertRedirect();

    $poll = Poll::sole();

    expect($poll->status)->toBe(PollStatus::Draft)
        ->and($poll->owner_id)->toBe($user->getKey())
        ->and($poll->visibility)->toBe(PollVisibility::Public)
        ->and($poll->voting_method)->toBe(VotingMethod::Ranking)
        ->and($poll->option_mode)->toBe(PollOptionMode::OwnerOnly)
        ->and($poll->published_at)->toBeNull();
});

it('does not let a guest create a poll', function () {
    $this->post(route('polls.store'), pollPayload())->assertRedirect(route('login'));

    expect(Poll::count())->toBe(0);
});

it('does not let an unconfirmed account create a poll', function () {
    $this->actingAs(unverifiedUser())
        ->post(route('polls.store'), pollPayload())
        ->assertRedirect(route('verification.notice'));

    expect(Poll::count())->toBe(0);
});

it('stores the schedule in UTC while keeping the poll time zone', function () {
    $user = verifiedUser();

    $this->actingAs($user)->post(route('polls.store'), pollPayload([
        'timezone' => 'Europe/Lisbon',
        'options_open_at' => '2026-08-01T09:00',
        'options_close_at' => '2026-08-03T09:00',
        'voting_open_at' => '2026-08-04T09:00',
        'voting_close_at' => '2026-08-06T09:00',
    ]));

    $poll = Poll::sole();

    // Lisbon is UTC+1 in August, so 09:00 local is 08:00 UTC.
    expect($poll->timezone)->toBe('Europe/Lisbon')
        ->and($poll->options_open_at->utc()->format('Y-m-d H:i'))->toBe('2026-08-01 08:00')
        ->and($poll->voting_close_at->utc()->format('Y-m-d H:i'))->toBe('2026-08-06 08:00');
});

it('handles a time zone whose offset differs from the server', function () {
    $user = verifiedUser();

    $this->actingAs($user)->post(route('polls.store'), pollPayload([
        'timezone' => 'Pacific/Auckland',
        'options_open_at' => '2026-08-01T09:00',
        'options_close_at' => '2026-08-03T09:00',
        'voting_open_at' => '2026-08-04T09:00',
        'voting_close_at' => '2026-08-06T09:00',
    ]));

    $poll = Poll::sole();

    expect($poll->options_open_at->utc()->format('Y-m-d H:i'))->toBe('2026-07-31 21:00')
        ->and($poll->options_open_at->setTimezone('Pacific/Auckland')->format('Y-m-d H:i'))->toBe('2026-08-01 09:00');
});

it('rejects a schedule that is not in chronological order', function (array $overrides) {
    $this->actingAs(verifiedUser())
        ->post(route('polls.store'), pollPayload($overrides))
        ->assertSessionHasErrors('voting_close_at');

    expect(Poll::count())->toBe(0);
})->with([
    'collection closes before it opens' => [[
        'options_open_at' => '2026-08-05T09:00',
        'options_close_at' => '2026-08-01T09:00',
        'voting_open_at' => '2026-08-06T09:00',
        'voting_close_at' => '2026-08-08T09:00',
    ]],
    'voting opens before collection closes' => [[
        'options_open_at' => '2026-08-01T09:00',
        'options_close_at' => '2026-08-06T09:00',
        'voting_open_at' => '2026-08-04T09:00',
        'voting_close_at' => '2026-08-08T09:00',
    ]],
    'voting closes when it opens' => [[
        'options_open_at' => '2026-08-01T09:00',
        'options_close_at' => '2026-08-02T09:00',
        'voting_open_at' => '2026-08-04T09:00',
        'voting_close_at' => '2026-08-04T09:00',
    ]],
]);

it('allows option collection to begin immediately', function () {
    $now = CarbonImmutable::now('Europe/Lisbon');

    $this->actingAs(verifiedUser())
        ->post(route('polls.store'), pollPayload([
            'options_open_at' => $now->format('Y-m-d\TH:i'),
        ]))
        ->assertSessionHasNoErrors();

    expect(Poll::count())->toBe(1);
});

it('requires an approval limit only for approval polls', function () {
    $user = verifiedUser();

    $this->actingAs($user)
        ->post(route('polls.store'), pollPayload([
            'voting_method' => 'approval',
            'approval_selection_limit' => null,
        ]))
        ->assertSessionHasErrors('approval_selection_limit');

    $this->actingAs($user)
        ->post(route('polls.store'), pollPayload(['voting_method' => 'ranking']))
        ->assertSessionHasNoErrors();

    expect(Poll::sole()->approval_selection_limit)->toBeNull();
});

it('requires an approval limit of at least one', function () {
    $this->actingAs(verifiedUser())
        ->post(route('polls.store'), pollPayload([
            'voting_method' => 'approval',
            'approval_selection_limit' => 0,
        ]))
        ->assertSessionHasErrors('approval_selection_limit');
});

it('keeps the approval limit for approval polls', function () {
    $this->actingAs(verifiedUser())
        ->post(route('polls.store'), pollPayload([
            'voting_method' => 'approval',
            'approval_selection_limit' => 3,
        ]));

    expect(Poll::sole()->approval_selection_limit)->toBe(3);
});

it('invites the chosen people when creating a private poll', function () {
    Notification::fake();

    $owner = verifiedUser();
    $first = verifiedUser();
    $second = verifiedUser();

    $this->actingAs($owner)->post(route('polls.store'), pollPayload([
        'visibility' => 'private',
        'invitee_ids' => [$first->getKey(), $second->getKey()],
    ]));

    $poll = Poll::sole();

    expect($poll->invitations()->count())->toBe(2)
        ->and($poll->invitations()->pluck('user_id')->sort()->values()->all())
        ->toBe(collect([$first->getKey(), $second->getKey()])->sort()->values()->all());
});

it('rejects invitees who are not real accounts', function () {
    $this->actingAs(verifiedUser())
        ->post(route('polls.store'), pollPayload([
            'visibility' => 'private',
            'invitee_ids' => [999999],
        ]))
        ->assertSessionHasErrors('invitee_ids.0');

    expect(Poll::count())->toBe(0);
});

it('ignores invitees on a public poll', function () {
    $owner = verifiedUser();
    $other = verifiedUser();

    $this->actingAs($owner)->post(route('polls.store'), pollPayload([
        'visibility' => 'public',
        'invitee_ids' => [$other->getKey()],
    ]));

    expect(Poll::sole()->invitations()->count())->toBe(0);
});

it('gives every poll a unique, unguessable public identifier', function () {
    $user = verifiedUser();

    $this->actingAs($user)->post(route('polls.store'), pollPayload(['title' => 'First poll']));
    $this->actingAs($user)->post(route('polls.store'), pollPayload(['title' => 'Second poll']));

    $ids = Poll::pluck('public_id');

    expect($ids)->toHaveCount(2)
        ->and($ids->unique())->toHaveCount(2);

    foreach ($ids as $publicId) {
        expect(mb_strlen($publicId))->toBe(32)
            ->and($publicId)->toMatch('/^[A-Za-z0-9]+$/');
    }
});

it('never exposes a sequential identifier in a participant link', function () {
    $poll = Poll::factory()->collectingOptions()->create();

    expect(route('poll.show', $poll))
        ->toContain($poll->public_id)
        ->not->toContain('/polls/'.$poll->getKey());
});

it('validates the required poll fields', function (array $payload, string $field) {
    $this->actingAs(verifiedUser())
        ->post(route('polls.store'), $payload)
        ->assertSessionHasErrors($field);
})->with([
    'missing title' => [fn () => pollPayload(['title' => '']), 'title'],
    'unknown visibility' => [fn () => pollPayload(['visibility' => 'secret']), 'visibility'],
    'unknown method' => [fn () => pollPayload(['voting_method' => 'lottery']), 'voting_method'],
    'unknown option mode' => [fn () => pollPayload(['option_mode' => 'anyone']), 'option_mode'],
    'invalid timezone' => [fn () => array_merge(pollPayload(), ['timezone' => 'Mars/Olympus']), 'timezone'],
    'title too long' => [fn () => pollPayload(['title' => str_repeat('a', 161)]), 'title'],
]);

it('records the creation in the poll activity log', function () {
    $this->actingAs(verifiedUser())->post(route('polls.store'), pollPayload());

    expect(Poll::sole()->activityLogs()->count())->toBe(1);
});
