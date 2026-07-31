<?php

declare(strict_types=1);

use App\Models\Poll;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Every control name a page renders, in submission order.
 *
 * These tests exist because the suite could previously not tell the difference
 * between a working form and one whose inputs carried no `name` attribute: every
 * other test posts an array straight to the route, so the browser's side of the
 * contract was never checked. A control with no name submits nothing.
 *
 * @return array<int, string>
 */
function renderedControlNames(string $html): array
{
    preg_match_all('/<(?:input|select|textarea)\b[^>]*>/i', $html, $tags);

    $names = [];

    foreach ($tags[0] as $tag) {
        if (preg_match('/\bname="([^"]+)"/', $tag, $match) === 1) {
            $names[] = $match[1];
        }
    }

    return array_values(array_unique($names));
}

/**
 * The ids a page's labels point at, so a label with no matching control shows up.
 *
 * @return array<int, string>
 */
function renderedLabelTargets(string $html): array
{
    preg_match_all('/<label[^>]*\bfor="([^"]+)"/', $html, $matches);

    return array_values(array_unique($matches[1]));
}

/**
 * @return array<int, string>
 */
function renderedControlIds(string $html): array
{
    preg_match_all('/<(?:input|select|textarea)\b[^>]*\bid="([^"]+)"/i', $html, $matches);

    return array_values(array_unique($matches[1]));
}

/*
|--------------------------------------------------------------------------
| Every form declares the fields its route validates
|--------------------------------------------------------------------------
*/

it('renders a name attribute on every control of every form', function (string $route, array $expected) {
    $names = renderedControlNames($this->get($route)->assertSuccessful()->getContent());

    expect(array_values(array_diff($expected, $names)))->toBe([]);
})->with(fn () => [
    'login' => [
        fn () => route('login'),
        ['_token', 'email', 'password', 'remember'],
    ],
    'register' => [
        fn () => route('register'),
        ['_token', 'name', 'email', 'password', 'password_confirmation'],
    ],
    'forgot password' => [
        fn () => route('password.request'),
        ['_token', 'email'],
    ],
    'reset password' => [
        fn () => route('password.reset', ['token' => 'a-token', 'email' => 'ana@example.test']),
        ['_token', 'token', 'email', 'password', 'password_confirmation'],
    ],
]);

it('renders a name attribute on every control behind authentication', function (string $field) {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();

    $html = $this->actingAs($owner)->get(route('polls.create'))->assertSuccessful()->getContent()
        .$this->actingAs($owner)->get(route('polls.edit', $poll))->assertSuccessful()->getContent()
        .$this->actingAs($owner)->get(route('polls.options.index', $poll))->assertSuccessful()->getContent()
        .$this->actingAs($owner)->get(route('profile.edit'))->assertSuccessful()->getContent();

    expect(renderedControlNames($html))->toContain($field);
})->with([
    // Poll form
    ['title'], ['description'], ['instructions'], ['visibility'], ['voting_method'], ['option_mode'],
    ['approval_selection_limit'], ['max_participants'], ['timezone'],
    ['options_open_at'], ['options_close_at'], ['voting_open_at'], ['voting_close_at'],
    ['publish_results_automatically'], ['allow_ballot_edits'], ['allow_participant_option_edits'],
    ['show_option_submitter_names'], ['anonymous_results'],
    // Option form
    ['subject'],
    // Profile
    ['poll_view_mode'], ['show_in_rankings'], ['current_password'], ['password_confirmation'],
]);

it('never leaves a Blade component name rendered as text', function (string $route) {
    $html = $this->get($route)->assertSuccessful()->getContent();

    /*
     * A deleted or misspelled component does not raise an error — Blade emits its
     * dotted view name as literal text, which is easy to ship unnoticed. This has
     * happened twice in this codebase, so it is asserted rather than watched for.
     */
    expect($html)->not->toMatch('/\bcomponents\.[a-z0-9-]+(\.[a-z0-9-]+)*\b/');
})->with([
    fn () => route('home'),
    fn () => route('login'),
    fn () => route('register'),
    fn () => route('password.request'),
    fn () => route('polls.public.index'),
    fn () => route('rankings.index'),
    fn () => route('docs.show', 'introduction'),
]);

it('renders no component name as text on the authenticated pages either', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    foreach ([
        route('dashboard'),
        route('polls.create'),
        route('polls.show', $poll),
        route('polls.options.index', $poll),
        route('profile.edit'),
        route('poll.show', $poll),
    ] as $route) {
        $html = $this->actingAs($owner)->get($route)->assertSuccessful()->getContent();

        expect($html)->not->toMatch('/\bcomponents\.[a-z0-9-]+(\.[a-z0-9-]+)*\b/');
    }
});

it('renders a name attribute on the admin forms', function () {
    $admin = User::factory()->admin()->create();

    expect(renderedControlNames($this->actingAs($admin)
        ->get(route('admin.users.show', verifiedUser()))
        ->getContent()))->toContain('role');
});

it('offers a visitor no participation controls on a public poll', function () {
    $poll = Poll::factory()->publicVisibility()->collectingOptions()->openToParticipants()->create();

    $names = renderedControlNames($this->get(route('poll.show', $poll))->getContent());

    // Nothing to fill in: the page invites the visitor to sign in instead.
    expect($names)->not->toContain('display_name')
        ->and($names)->not->toContain('subject')
        ->and($names)->not->toContain('submitted_by_name');
});

/*
|--------------------------------------------------------------------------
| Labels and controls are wired together
|--------------------------------------------------------------------------
*/

it('points every label at a control that exists', function (string $route) {
    $html = $this->get($route)->assertSuccessful()->getContent();

    $ids = renderedControlIds($html);

    expect(array_values(array_diff(renderedLabelTargets($html), $ids)))->toBe([]);
})->with(fn () => [
    [fn () => route('login')],
    [fn () => route('register')],
    [fn () => route('password.request')],
]);

it('points every label at a control that exists on the poll form', function () {
    $owner = verifiedUser();
    $html = $this->actingAs($owner)->get(route('polls.create'))->assertSuccessful()->getContent();

    $ids = renderedControlIds($html);

    expect(array_values(array_diff(renderedLabelTargets($html), $ids)))->toBe([]);
});

/*
|--------------------------------------------------------------------------
| Validation state reaches the control
|--------------------------------------------------------------------------
*/

it('marks a control invalid and points it at its error message', function () {
    $this->post(route('login'), ['email' => '', 'password' => '']);

    $html = $this->get(route('login'))->assertSuccessful()->getContent();

    expect($html)->toContain('aria-invalid="true"')
        ->toContain('aria-describedby="email-error"')
        ->toContain('id="email-error"');
});

it('links help text to its control', function () {
    $owner = verifiedUser();
    $html = $this->actingAs($owner)->get(route('polls.create'))->assertSuccessful()->getContent();

    // The title field has help text and no error, so it is described by the help.
    expect($html)->toContain('aria-describedby="title-help"')
        ->toContain('id="title-help"');
});

/*
|--------------------------------------------------------------------------
| The round trip: submit what the rendered form would submit
|--------------------------------------------------------------------------
*/

it('logs in using only the fields the rendered form declares', function () {
    $user = verifiedUser(['password' => Hash::make('correct-horse-battery')]);

    $names = renderedControlNames($this->get(route('login'))->getContent());

    // Build the payload from what the browser would actually send.
    $payload = [];

    foreach ($names as $name) {
        $payload[$name] = match ($name) {
            'email' => $user->email,
            'password' => 'correct-horse-battery',
            '_token' => csrf_token(),
            default => '1',
        };
    }

    $this->post(route('login'), $payload)->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('creates a poll using only the fields the rendered form declares', function () {
    $owner = verifiedUser();

    $names = renderedControlNames($this->actingAs($owner)->get(route('polls.create'))->getContent());
    $payload = pollPayload();

    // Every key the server needs must be a control the form actually renders.
    foreach (array_keys($payload) as $field) {
        if ($payload[$field] === null) {
            continue;
        }

        expect($names)->toContain($field);
    }

    $this->actingAs($owner)
        ->post(route('polls.store'), $payload)
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Poll::count())->toBe(1);
});

it('submits an option using only the fields the rendered form declares', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();

    $names = renderedControlNames(
        $this->actingAs($owner)->get(route('polls.options.index', $poll))->getContent()
    );

    foreach (['subject', 'description'] as $field) {
        expect($names)->toContain($field);
    }

    expect($names)->not->toContain('submitted_by_name');

    $this->actingAs($owner)
        ->post(route('polls.options.store', $poll), [
            'subject' => 'Serra da Estrela',
            'description' => 'Three hours by coach.',
        ])
        ->assertSessionHasNoErrors();

    expect($poll->options()->count())->toBe(1);
});

it('asks a participant for nothing but a subject and a description', function () {
    $poll = Poll::factory()->collectingOptions()->openToParticipants()->create();

    $names = renderedControlNames($this->actingAs(verifiedUser())
        ->get(route('poll.show', $poll))
        ->getContent());

    // Attribution is not a field, so there is nothing here to disagree with the
    // account, and nothing for a crafted request to override.
    expect($names)->toContain('subject')
        ->and($names)->toContain('description')
        ->and($names)->not->toContain('submitted_by_name')
        ->and($names)->not->toContain('display_name')
        ->and($names)->not->toContain('submitted_by_user_id');
});

/*
|--------------------------------------------------------------------------
| Old input survives a failed submission
|--------------------------------------------------------------------------
*/

it('puts submitted values back into the form when validation fails', function () {
    $this->post(route('register'), [
        'name' => 'Ana Ferreira',
        'email' => 'not-an-email',
        'password' => 'short',
        'password_confirmation' => 'different',
    ])->assertSessionHasErrors(['email', 'password']);

    $html = $this->get(route('register'))->assertSuccessful()->getContent();

    // The point of the bug this guards: the form came back blank because nothing
    // had been submitted under a recognised name.
    expect($html)->toContain('value="Ana Ferreira"')
        ->toContain('value="not-an-email"');
});

it('keeps a poll draft\'s answers on the form when validation fails', function () {
    $owner = verifiedUser();

    $this->actingAs($owner)->post(route('polls.store'), pollPayload([
        'title' => 'Where should the retreat be?',
        'voting_close_at' => '2020-01-01T09:00',
    ]))->assertSessionHasErrors();

    expect($this->actingAs($owner)->get(route('polls.create'))->getContent())
        ->toContain('value="Where should the retreat be?"');
});
