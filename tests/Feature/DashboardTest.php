<?php

declare(strict_types=1);

use App\Enums\CollectionViewMode;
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

it('shows every relevant poll in one collection whatever phase it is in', function () {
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
        // One collection with one total, not five capped sections.
        ->assertSee(trans_choice('common.results.count', 4, ['count' => 4]));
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

it('shows an empty state when there is nothing to show', function () {
    $this->actingAs(verifiedUser())
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee(__('dashboard.empty'));
});

it('distinguishes an empty collection from an over-filtered one', function () {
    $user = verifiedUser();
    Poll::factory()->forOwner($user)->draft()->create(['title' => 'My draft poll']);

    $this->actingAs($user)
        ->get(route('dashboard', ['status' => 'voting']))
        ->assertSuccessful()
        ->assertSee(__('dashboard.empty_filtered'))
        ->assertDontSee(__('dashboard.empty'))
        ->assertSee(__('common.actions.clear_filters'));
});

it('filters and paginates the collection', function () {
    $user = verifiedUser();

    Poll::factory()->forOwner($user)->count(15)->draft()->create();
    Poll::factory()->forOwner($user)->voting()->create(['title' => 'Distinctive voting poll']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee(trans_choice('common.results.count', 16, ['count' => 16]));

    $this->actingAs($user)
        ->get(route('dashboard', ['status' => 'voting']))
        ->assertSuccessful()
        ->assertSee('Distinctive voting poll')
        ->assertSee(trans_choice('common.results.count', 1, ['count' => 1]));

    $this->actingAs($user)
        ->get(route('dashboard', ['term' => 'Distinctive']))
        ->assertSuccessful()
        ->assertSee('Distinctive voting poll');

    // 12 per page, so a second page must exist for 16 polls.
    $this->actingAs($user)
        ->get(route('dashboard', ['page' => 2]))
        ->assertSuccessful();
});

it('filters by the reader\'s role in the poll', function () {
    $user = verifiedUser();

    Poll::factory()->forOwner($user)->draft()->create(['title' => 'Mine']);

    $theirs = Poll::factory()->privateVisibility()->collectingOptions()->create(['title' => 'Theirs']);
    PollInvitation::factory()->create(['poll_id' => $theirs->getKey(), 'user_id' => $user->getKey()]);

    $this->actingAs($user)
        ->get(route('dashboard', ['role' => 'owner']))
        ->assertSee('Mine')
        ->assertDontSee('Theirs');

    $this->actingAs($user)
        ->get(route('dashboard', ['role' => 'invited']))
        ->assertSee('Theirs')
        ->assertDontSee('Mine');
});

it('filters by the reader\'s participation state', function () {
    $voter = verifiedUser();

    [$unanswered] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);
    $unanswered->update(['title' => 'Still needs me']);
    participantFor($unanswered, $voter);

    [$answered, $options] = votingPoll(verifiedUser(), ['Gamma', 'Delta']);
    $answered->update(['title' => 'Already answered']);
    $this->actingAs($voter)->post(route('poll.ballot.store', $answered), [
        'rankings' => [$options['Gamma']->id => 1, $options['Delta']->id => 2],
    ]);

    $this->actingAs($voter)
        ->get(route('dashboard', ['participation' => 'needs_vote']))
        ->assertSee('Still needs me')
        ->assertDontSee('Already answered');

    $this->actingAs($voter)
        ->get(route('dashboard', ['participation' => 'voted']))
        ->assertSee('Already answered')
        ->assertDontSee('Still needs me');
});

it('keeps filters in the query string so a view can be shared', function () {
    $user = verifiedUser();
    Poll::factory()->forOwner($user)->count(14)->voting()->create();

    $response = $this->actingAs($user)
        ->get(route('dashboard', ['status' => 'voting', 'sort' => 'title', 'view' => 'list']))
        ->assertSuccessful();

    // The paginator's own links must carry the state, or page two silently
    // reverts to an unfiltered, differently sorted collection.
    expect($response->getContent())
        ->toContain('status=voting')
        ->toContain('sort=title');
});

it('sorts deterministically so pagination never repeats or skips a poll', function () {
    $user = verifiedUser();

    // Same timestamp on every poll: without a tiebreak the order is arbitrary.
    $shared = now()->subDay();
    Poll::factory()->forOwner($user)->count(20)->draft()->create([
        'created_at' => $shared,
        'updated_at' => $shared,
    ]);

    $seen = [];

    foreach ([1, 2] as $page) {
        $response = $this->actingAs($user)->get(route('dashboard', ['page' => $page]))->assertSuccessful();

        foreach (Poll::pluck('title') as $title) {
            if (str_contains($response->getContent(), e($title))) {
                $seen[] = $title;
            }
        }
    }

    expect($seen)->toHaveCount(20)
        ->and(array_unique($seen))->toHaveCount(20);
});

it('offers both layouts and remembers the one chosen', function () {
    $user = verifiedUser();
    Poll::factory()->forOwner($user)->voting()->create(['title' => 'Layout poll']);

    $this->actingAs($user)
        ->get(route('dashboard', ['view' => 'list']))
        ->assertSuccessful()
        ->assertSee(__('polls.list.poll'))
        ->assertSee('Layout poll');

    expect($user->fresh()->pollViewMode())->toBe(CollectionViewMode::List);

    // The preference sticks without the parameter.
    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee(__('polls.list.poll'));

    $this->actingAs($user)
        ->get(route('dashboard', ['view' => 'card']))
        ->assertSuccessful()
        ->assertDontSee(__('polls.list.poll'));

    expect($user->fresh()->pollViewMode())->toBe(CollectionViewMode::Card);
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

    // Language and theme have their own endpoints, which the account menu and the
    // account page both post to.
    $this->actingAs($user)->post(route('locale.update'), ['locale' => 'pt-PT']);
    $this->actingAs($user)->post(route('theme.update'), ['theme' => 'dark']);

    expect($user->fresh()->locale)->toBe('pt-PT')
        ->and($user->fresh()->theme)->toBe(ThemePreference::Dark);

    $this->actingAs($user)
        ->put(route('profile.preferences.update'), ['poll_view_mode' => 'list'])
        ->assertSessionHas('status', __('profile.preferences.saved'));

    expect($user->fresh()->pollViewMode())->toBe(CollectionViewMode::List);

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
