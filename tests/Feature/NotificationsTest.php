<?php

declare(strict_types=1);

use App\Achievements\AchievementRegistry;
use App\Enums\NotificationCategory;
use App\Models\Poll;
use App\Models\User;
use App\Notifications\AchievementUnlockedNotification;
use App\Notifications\PollNotification;
use App\Notifications\VotingOpenedNotification;
use App\Support\FlashNotifications;
use App\Support\NotificationPresenter;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\URL;

/**
 * Files a notification directly, the way a queued listener would once it ran.
 *
 * @param  array<string, mixed>  $overrides
 */
function fileNotification(User $user, array $overrides = []): DatabaseNotification
{
    $notification = $user->notifications()->create(array_merge([
        'id' => Str::uuid()->toString(),
        'type' => PollNotification::class,
        'data' => [
            'category' => NotificationCategory::Poll->value,
            'key' => 'notifications.voting_opened',
            'params' => ['poll' => 'Retreat destination'],
            'url' => null,
        ],
        'read_at' => null,
    ], $overrides));

    return $notification;
}

/*
|--------------------------------------------------------------------------
| What gets stored
|--------------------------------------------------------------------------
*/

it('stores a translation key and its parameters rather than rendered text', function () {
    $user = User::factory()->create();
    $achievement = app(AchievementRegistry::class)->get('welcome');

    $user->notify(new AchievementUnlockedNotification($achievement));

    $data = $user->notifications()->sole()->data;

    expect($data)->toHaveKeys(['category', 'key', 'params'])
        ->and($data['key'])->toBe('notifications.achievement_unlocked')
        // No rendered HTML, and no rendered sentence either.
        ->and(json_encode($data))->not->toContain('<');
});

it('renders a stored notification in the reader\'s current language', function () {
    $user = User::factory()->create(['locale' => 'en']);
    $notification = fileNotification($user);
    $presenter = app(NotificationPresenter::class);

    app()->setLocale('en');
    $english = $presenter->present($notification)->title;

    app()->setLocale('pt-PT');
    $portuguese = $presenter->present($notification)->title;

    // The same row, read twice, in two languages. This is the whole reason the
    // payload holds a key instead of a sentence.
    expect($english)->not->toBe($portuguese)
        ->and($english)->toBe(trans('notifications.voting_opened.title', [], 'en'));
});

it('still renders a notification stored before keys were used', function () {
    $user = User::factory()->create();

    // The shape written by the earlier implementation: title and body, no key.
    $notification = fileNotification($user, ['data' => [
        'category' => NotificationCategory::Poll->value,
        'title' => 'A poll you follow has opened',
        'body' => 'Cast your ballot before Friday.',
    ]]);

    $view = app(NotificationPresenter::class)->present($notification);

    expect($view->title)->toBe('A poll you follow has opened')
        ->and($view->body)->toBe('Cast your ballot before Friday.');
});

it('survives a payload with no usable content at all', function () {
    $user = User::factory()->create();
    $notification = fileNotification($user, ['data' => []]);

    $view = app(NotificationPresenter::class)->present($notification);

    expect($view->title)->toBe(__('notifications.unavailable'))
        ->and($view->url)->toBeNull();
});

/*
|--------------------------------------------------------------------------
| The list
|--------------------------------------------------------------------------
*/

it('requires a signed-in account', function () {
    $this->get(route('notifications.index'))->assertRedirect(route('login'));
});

it('shows the reader their own notifications', function () {
    $user = User::factory()->create(['locale' => 'en']);
    fileNotification($user);

    $this->actingAs($user)->get(route('notifications.index'))
        ->assertSuccessful()
        ->assertSee(__('notifications.voting_opened.title'));
});

it('never shows one account another account\'s notifications', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    fileNotification($theirs, ['data' => [
        'category' => NotificationCategory::Poll->value,
        'title' => 'A private matter',
    ]]);

    $this->actingAs($mine)->get(route('notifications.index'))
        ->assertSuccessful()
        ->assertDontSee('A private matter');
});

it('does not mark anything read simply because the page was opened', function () {
    $user = User::factory()->create();
    fileNotification($user);
    fileNotification($user);

    $this->actingAs($user)->get(route('notifications.index'))->assertSuccessful();

    // A list that clears itself on sight cannot be used to track what still needs
    // attention, so reading stays an explicit act.
    expect($user->unreadNotifications()->count())->toBe(2);
});

it('filters to unread only', function () {
    $user = User::factory()->create();
    fileNotification($user, ['data' => [
        'category' => NotificationCategory::Poll->value,
        'title' => 'Still unread',
    ]]);
    fileNotification($user, [
        'read_at' => now(),
        'data' => [
            'category' => NotificationCategory::Poll->value,
            'title' => 'Already read',
        ],
    ]);

    $this->actingAs($user)->get(route('notifications.index', ['filter' => 'unread']))
        ->assertSuccessful()
        ->assertSee('Still unread')
        ->assertDontSee('Already read');
});

it('filters by category', function () {
    $user = User::factory()->create();
    fileNotification($user, ['data' => [
        'category' => NotificationCategory::Poll->value,
        'title' => 'About a poll',
    ]]);
    fileNotification($user, ['data' => [
        'category' => NotificationCategory::Achievement->value,
        'title' => 'About an achievement',
    ]]);

    $this->actingAs($user)->get(route('notifications.index', ['category' => 'achievement']))
        ->assertSuccessful()
        ->assertSee('About an achievement')
        ->assertDontSee('About a poll');
});

it('ignores a category that does not exist rather than failing', function () {
    $user = User::factory()->create();
    fileNotification($user, ['data' => [
        'category' => NotificationCategory::Poll->value,
        'title' => 'About a poll',
    ]]);

    $this->actingAs($user)->get(route('notifications.index', ['category' => 'nonsense']))
        ->assertSuccessful()
        ->assertSee('About a poll');
});

/*
|--------------------------------------------------------------------------
| Reading and deleting
|--------------------------------------------------------------------------
*/

it('marks one notification read', function () {
    $user = User::factory()->create();
    $notification = fileNotification($user);

    $this->actingAs($user)
        ->from(route('notifications.index'))
        ->post(route('notifications.read.one', $notification->id))
        ->assertRedirect(route('notifications.index'));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('marks everything read on request', function () {
    $user = User::factory()->create();
    fileNotification($user);
    fileNotification($user);

    $this->actingAs($user)
        ->from(route('notifications.index'))
        ->post(route('notifications.read'))
        ->assertRedirect(route('notifications.index'));

    expect($user->unreadNotifications()->count())->toBe(0);
});

it('deletes one notification', function () {
    $user = User::factory()->create();
    $notification = fileNotification($user);

    $this->actingAs($user)
        ->from(route('notifications.index'))
        ->delete(route('notifications.destroy', $notification->id));

    expect(DatabaseNotification::find($notification->id))->toBeNull();
});

it('refuses to mark another account\'s notification read', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();
    $notification = fileNotification($theirs);

    $this->actingAs($mine)
        ->post(route('notifications.read.one', $notification->id))
        ->assertNotFound();

    expect($notification->fresh()->read_at)->toBeNull();
});

it('refuses to delete another account\'s notification', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();
    $notification = fileNotification($theirs);

    $this->actingAs($mine)
        ->delete(route('notifications.destroy', $notification->id))
        ->assertNotFound();

    expect(DatabaseNotification::find($notification->id))->not->toBeNull();
});

it('marks read only the reader\'s own notifications when marking all', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();
    fileNotification($mine);
    $other = fileNotification($theirs);

    $this->actingAs($mine)->from(route('notifications.index'))->post(route('notifications.read'));

    expect($mine->unreadNotifications()->count())->toBe(0)
        ->and($other->fresh()->read_at)->toBeNull();
});

it('reads a notification only through a write method', function () {
    $user = User::factory()->create();
    $notification = fileNotification($user);

    // GET is for reading the page; changing state takes a POST.
    $this->actingAs($user)
        ->get('/notifications/'.$notification->id.'/read')
        ->assertMethodNotAllowed();
});

/*
|--------------------------------------------------------------------------
| The bell
|--------------------------------------------------------------------------
*/

it('counts unread notifications on the bell', function () {
    $user = User::factory()->create(['locale' => 'en']);
    fileNotification($user);
    fileNotification($user);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee(trans_choice('notifications.bell.with_unread', 2, ['count' => 2]), false);
});

it('says so plainly when there is nothing unread', function () {
    $user = User::factory()->create(['locale' => 'en']);
    fileNotification($user, ['read_at' => now()]);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee(__('notifications.bell.none'), false);
});

/*
|--------------------------------------------------------------------------
| The on-screen overlay
|--------------------------------------------------------------------------
*/

it('files a notification caused by the reader as already read, and queues it on screen', function () {
    $user = User::factory()->create();
    $achievement = app(AchievementRegistry::class)->get('welcome');

    $flash = app(FlashNotifications::class);

    $stored = $flash->send($user, new AchievementUnlockedNotification($achievement));

    // Stored and read: the overlay below *is* the reader seeing it, so it must not
    // also sit unread on the bell.
    expect($stored->read_at)->not->toBeNull()
        ->and($user->unreadNotifications()->count())->toBe(0)
        ->and($flash->queued())->toHaveCount(1);
});

it('leaves a notification the reader did not cause unread on the bell', function () {
    $user = User::factory()->create();

    // Not through FlashNotifications: nobody is looking at a screen when this arrives.
    $user->notify(new AchievementUnlockedNotification(
        app(AchievementRegistry::class)->get('welcome')
    ));

    expect($user->unreadNotifications()->count())->toBe(1)
        ->and(app(FlashNotifications::class)->queued())->toBeEmpty();
});

it('queues already-translated text for the overlay, never markup', function () {
    $user = User::factory()->create(['locale' => 'en']);
    $flash = app(FlashNotifications::class);

    $flash->send($user, new AchievementUnlockedNotification(
        app(AchievementRegistry::class)->get('welcome')
    ));

    $queued = $flash->queued()[0];

    expect($queued['title'])->toBeString()
        ->and($queued)->toHaveKeys(['category', 'variant', 'icon', 'title'])
        ->and(json_encode($queued))->not->toContain('<');
});

it('shows the overlay once and not again on the next request', function () {
    $user = User::factory()->unverified()->create(['locale' => 'en']);

    // Confirming the address unlocks `welcome`, which flashes an overlay.
    $this->actingAs($user)->get(URL::signedRoute('verification.verify', [
        'id' => $user->getKey(),
        'hash' => sha1($user->getEmailForVerification()),
    ]));

    $first = $this->actingAs($user)->get(route('dashboard'));
    $first->assertSuccessful()->assertSee('data-flash-notification', false);

    // Flashed, not stored: a reload must not replay it.
    $this->actingAs($user)->get(route('dashboard'))
        ->assertSuccessful()
        ->assertDontSee('data-flash-notification', false);
});

it('announces the overlay politely to assistive technology', function () {
    $user = User::factory()->unverified()->create(['locale' => 'en']);

    $this->actingAs($user)->get(URL::signedRoute('verification.verify', [
        'id' => $user->getKey(),
        'hash' => sha1($user->getEmailForVerification()),
    ]));

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSuccessful()
        // Polite rather than assertive, and never focus-stealing: the reader is in the
        // middle of something else.
        ->assertSee('aria-live="polite"', false)
        ->assertSee(__('notifications.dismiss'), false);
});

/*
|--------------------------------------------------------------------------
| Pruning
|--------------------------------------------------------------------------
*/

it('prunes read notifications past the retention window', function () {
    $user = User::factory()->create();

    $old = fileNotification($user, ['read_at' => now()->subYear(), 'created_at' => now()->subYear()]);
    $recent = fileNotification($user, ['read_at' => now(), 'created_at' => now()]);

    $this->artisan('notifications:prune')->assertSuccessful();

    expect(DatabaseNotification::find($old->id))->toBeNull()
        ->and(DatabaseNotification::find($recent->id))->not->toBeNull();
});

it('never prunes something the reader has not seen', function () {
    $user = User::factory()->create();
    $unread = fileNotification($user, ['created_at' => now()->subYears(2)]);

    $this->artisan('notifications:prune')->assertSuccessful();

    // Deleting an unread notification would silently lose it.
    expect(DatabaseNotification::find($unread->id))->not->toBeNull();
});

it('keeps achievement notifications for the life of the account', function () {
    $user = User::factory()->create();
    $unlock = fileNotification($user, [
        'read_at' => now()->subYear(),
        'created_at' => now()->subYear(),
        'data' => [
            'category' => NotificationCategory::Achievement->value,
            'key' => 'notifications.achievement_unlocked',
            'params' => ['achievement' => 'Welcome', 'points' => 5],
        ],
    ]);

    $this->artisan('notifications:prune')->assertSuccessful();

    // A record of something earned, not a transient alert.
    expect(DatabaseNotification::find($unlock->id))->not->toBeNull();
});

it('writes nothing on a dry run', function () {
    $user = User::factory()->create();
    $old = fileNotification($user, ['read_at' => now()->subYear(), 'created_at' => now()->subYear()]);

    $this->artisan('notifications:prune --dry-run')->assertSuccessful();

    expect(DatabaseNotification::find($old->id))->not->toBeNull();
});

/*
|--------------------------------------------------------------------------
| Poll notifications keep working
|--------------------------------------------------------------------------
*/

it('files a poll notification with a link back to the poll', function () {
    $owner = User::factory()->create();
    $poll = Poll::factory()->forOwner($owner)->voting()->create();
    $member = User::factory()->create();

    $member->notify(new VotingOpenedNotification($poll));

    $view = app(NotificationPresenter::class)->present($member->notifications()->sole());

    expect($view->category)->toBe(NotificationCategory::Poll)
        ->and($view->url)->toBe(route('poll.ballot.create', $poll));
});
