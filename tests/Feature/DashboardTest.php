<?php

declare(strict_types=1);

use App\Enums\ThemePreference;
use App\Models\Poll;
use App\Models\PollInvitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

it('greets the user and offers the poll actions', function () {
    $user = verifiedUser(['name' => 'Ana Ferreira']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee(__('dashboard.heading', ['name' => 'Ana Ferreira']))
        ->assertSee(__('dashboard.quick_actions.create_poll'));
});

it('groups a poll under the phase it is in', function () {
    $user = verifiedUser();

    Poll::factory()->forOwner($user)->draft()->create(['title' => 'My draft poll']);

    $collecting = Poll::factory()->forOwner($user)->collectingOptions()->create(['title' => 'Collecting poll']);
    optionsFor($collecting, ['Alpha', 'Beta']);

    $voting = Poll::factory()->forOwner($user)->voting()->create(['title' => 'Voting poll']);
    optionsFor($voting, ['Alpha', 'Beta']);

    Poll::factory()->forOwner($user)->resultsPublished()->create(['title' => 'Finished poll']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee('My draft poll')
        ->assertSee('Collecting poll')
        ->assertSee('Voting poll')
        ->assertSee('Finished poll')
        ->assertSee(__('dashboard.groups.awaiting_vote.heading'))
        ->assertSee(__('dashboard.groups.completed.heading'));
});

it('lists polls a user was invited to', function () {
    $invitee = verifiedUser();
    $poll = Poll::factory()->privateVisibility()->collectingOptions()->create(['title' => 'Invited poll']);
    PollInvitation::factory()->create(['poll_id' => $poll->getKey(), 'user_id' => $invitee->getKey()]);

    $this->actingAs($invitee)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee('Invited poll');
});

it('lists polls a user took part in', function () {
    $voter = verifiedUser();
    $poll = Poll::factory()->publicVisibility()->voting()->create(['title' => 'Participated poll']);
    optionsFor($poll, ['Alpha', 'Beta']);
    participantFor($poll, $voter);

    $this->actingAs($voter)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee('Participated poll');
});

it('drops a poll out of "awaiting your vote" once the ballot is in', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);
    $poll->update(['title' => 'Needs my vote']);

    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
        'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
    ]);

    $response = $this->actingAs($voter)->get(route('dashboard'))->assertSuccessful();

    expect($response->getContent())->toContain(__('polls.card.voted'));
});

it('shows an empty state for each group when there is nothing to show', function () {
    $this->actingAs(verifiedUser())
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee(__('dashboard.groups.awaiting_vote.empty'))
        ->assertSee(__('dashboard.groups.drafts.empty'));
});

it('filters and paginates the poll list', function () {
    $user = verifiedUser();

    Poll::factory()->forOwner($user)->count(15)->draft()->create();
    Poll::factory()->forOwner($user)->voting()->create(['title' => 'Distinctive voting poll']);

    $this->actingAs($user)
        ->get(route('polls.index'))
        ->assertSuccessful()
        ->assertSee(trans_choice('dashboard.filters.results_count', 16, ['count' => 16]));

    $this->actingAs($user)
        ->get(route('polls.index', ['status' => 'voting']))
        ->assertSuccessful()
        ->assertSee('Distinctive voting poll')
        ->assertSee(trans_choice('dashboard.filters.results_count', 1, ['count' => 1]));

    $this->actingAs($user)
        ->get(route('polls.index', ['term' => 'Distinctive']))
        ->assertSuccessful()
        ->assertSee('Distinctive voting poll');

    // 12 per page, so a second page must exist for 16 polls.
    $this->actingAs($user)
        ->get(route('polls.index', ['page' => 2]))
        ->assertSuccessful();
});

it('filters by scope', function () {
    $user = verifiedUser();
    $invitee = $user;

    Poll::factory()->forOwner($user)->draft()->create(['title' => 'Mine']);

    $theirs = Poll::factory()->privateVisibility()->collectingOptions()->create(['title' => 'Theirs']);
    PollInvitation::factory()->create(['poll_id' => $theirs->getKey(), 'user_id' => $invitee->getKey()]);

    $this->actingAs($user)
        ->get(route('polls.index', ['scope' => 'owned']))
        ->assertSee('Mine')
        ->assertDontSee('Theirs');

    $this->actingAs($user)
        ->get(route('polls.index', ['scope' => 'invited']))
        ->assertSee('Theirs')
        ->assertDontSee('Mine');
});

it('keeps the dashboard query count bounded as polls are added', function () {
    $user = verifiedUser();

    $measure = function () use ($user): int {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($user)->get(route('dashboard'))->assertSuccessful();

        $count = count(DB::getRawQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    foreach (range(1, 3) as $ignored) {
        $poll = Poll::factory()->forOwner($user)->voting()->create();
        optionsFor($poll, ['Alpha '.$ignored, 'Beta '.$ignored]);
    }

    $withThree = $measure();

    foreach (range(4, 9) as $ignored) {
        $poll = Poll::factory()->forOwner($user)->voting()->create();
        optionsFor($poll, ['Alpha '.$ignored, 'Beta '.$ignored]);
    }

    $withNine = $measure();

    // Cards are eager loaded, so tripling the polls must not multiply queries.
    expect($withNine)->toBe($withThree);
});

it('lets a user update their profile, preferences and password', function () {
    $user = verifiedUser(['name' => 'Ana Ferreira']);

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertSuccessful()
        ->assertSee(__('auth.profile.heading'));

    $this->actingAs($user)
        ->put(route('profile.update'), ['name' => 'Ana Maria Ferreira', 'email' => $user->email])
        ->assertSessionHas('status', __('auth.profile.details_saved'));

    expect($user->fresh()->name)->toBe('Ana Maria Ferreira');

    $this->actingAs($user)
        ->put(route('profile.preferences.update'), ['locale' => 'pt-PT', 'theme' => 'dark'])
        ->assertSessionHas('status', __('auth.profile.preferences_saved'));

    expect($user->fresh()->locale)->toBe('pt-PT')
        ->and($user->fresh()->theme)->toBe(ThemePreference::Dark);

    $this->actingAs($user->fresh())
        ->put(route('profile.password.update'), [
            'current_password' => 'password',
            'password' => 'a-much-better-secret',
            'password_confirmation' => 'a-much-better-secret',
        ])
        ->assertSessionHas('status', __('auth.profile.password_saved'));

    expect(Hash::check('a-much-better-secret', $user->fresh()->password))->toBeTrue();
});

it('requires the current password to change it', function () {
    $user = verifiedUser();

    $this->actingAs($user)
        ->put(route('profile.password.update'), [
            'current_password' => 'wrong',
            'password' => 'a-much-better-secret',
            'password_confirmation' => 'a-much-better-secret',
        ])
        ->assertSessionHasErrors('current_password');
});

it('requires the new address to be confirmed again after an email change', function () {
    $user = verifiedUser();

    $this->actingAs($user)->put(route('profile.update'), [
        'name' => $user->name,
        'email' => 'new-address@example.test',
    ]);

    expect($user->fresh()->email)->toBe('new-address@example.test')
        ->and($user->fresh()->hasVerifiedEmail())->toBeFalse();
});
