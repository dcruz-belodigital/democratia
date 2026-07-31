<?php

declare(strict_types=1);

use App\Enums\NotificationCategory;
use App\Enums\PollTransition;
use App\Models\Poll;
use App\Models\PollInvitation;
use App\Notifications\PollInvitationNotification;
use App\Notifications\VotingOpenedNotification;
use Illuminate\Support\Facades\Notification;

it('notifies people when they are invited to a private poll', function () {
    Notification::fake();

    $owner = verifiedUser(['name' => 'Rui Owner']);
    $invitee = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->collectingOptions()->create([
        'title' => 'Board decision',
    ]);

    $this->actingAs($owner)
        ->from(route('polls.invitations.index', $poll))
        ->post(route('polls.invitations.store', $poll), ['invitee_ids' => [$invitee->getKey()]])
        ->assertSessionHas('status', trans_choice('polls.invitations.invited', 1, ['count' => 1]));

    Notification::assertSentTo($invitee, PollInvitationNotification::class, function ($notification) use ($invitee) {
        $payload = $notification->toArray($invitee);

        /*
         * The payload stores a translation key and its parameters rather than rendered
         * text, so a reader who switches language sees their whole history in the new
         * one. What is asserted here is therefore the key and the parameters.
         */
        return $payload['key'] === 'notifications.poll_invitation'
            && $payload['category'] === NotificationCategory::Poll->value
            && $payload['params']['owner'] === 'Rui Owner'
            && $payload['params']['poll'] === 'Board decision';
    });
});

it('does not notify somebody twice for the same invitation', function () {
    Notification::fake();

    $owner = verifiedUser();
    $invitee = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->collectingOptions()->create();

    $this->actingAs($owner)->post(route('polls.invitations.store', $poll), ['invitee_ids' => [$invitee->getKey()]]);
    $this->actingAs($owner)->post(route('polls.invitations.store', $poll), ['invitee_ids' => [$invitee->getKey()]]);

    Notification::assertSentToTimes($invitee, PollInvitationNotification::class, 1);

    expect($poll->invitations()->count())->toBe(1);
});

it('notifies again when access is restored after a revocation', function () {
    Notification::fake();

    $owner = verifiedUser();
    $invitee = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->collectingOptions()->create();

    $this->actingAs($owner)->post(route('polls.invitations.store', $poll), ['invitee_ids' => [$invitee->getKey()]]);

    $invitation = $poll->invitations()->sole();

    $this->actingAs($owner)->delete(route('polls.invitations.destroy', [
        'poll' => $poll,
        'invitation' => $invitation,
    ]));

    $this->actingAs($owner)->post(route('polls.invitations.store', $poll), ['invitee_ids' => [$invitee->getKey()]]);

    Notification::assertSentToTimes($invitee, PollInvitationNotification::class, 2);

    expect($poll->invitations()->count())->toBe(1)
        ->and($poll->invitations()->sole()->grantsAccess())->toBeTrue();
});

it('stores an in-app notification a user can read', function () {
    $owner = verifiedUser();
    $invitee = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->collectingOptions()->create([
        'title' => 'Board decision',
    ]);

    $this->actingAs($owner)->post(route('polls.invitations.store', $poll), ['invitee_ids' => [$invitee->getKey()]]);

    expect($invitee->fresh()->unreadNotifications()->count())->toBe(1);

    $this->actingAs($invitee)
        ->get(route('notifications.index'))
        ->assertSuccessful()
        ->assertSee(__('notifications.poll_invitation.title'))
        ->assertSee('Board decision')
        ->assertSee(__('notifications.unread'));
});

it('marks notifications as read', function () {
    $owner = verifiedUser();
    $invitee = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->collectingOptions()->create();

    $this->actingAs($owner)->post(route('polls.invitations.store', $poll), ['invitee_ids' => [$invitee->getKey()]]);

    $this->actingAs($invitee)
        ->from(route('notifications.index'))
        ->post(route('notifications.read'))
        ->assertSessionHas('status', __('notifications.marked_all_read'));

    expect($invitee->fresh()->unreadNotifications()->count())->toBe(0);
});

it('notifies account holders of a public poll and nobody it has no address for', function () {
    Notification::fake();

    $owner = verifiedUser();
    $registered = verifiedUser();

    $poll = Poll::factory()->forOwner($owner)->publicVisibility()->collectingOptions()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    participantFor($poll, $registered);

    // A participant from before accounts were required. Democratia holds no
    // contact details for them, so they are silently skipped rather than failing
    // the whole notification pass.
    legacyGuestParticipantFor($poll);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::StartVoting->value,
    ]));

    Notification::assertSentToTimes($registered, VotingOpenedNotification::class, 1);
    Notification::assertCount(1);
});

it('shows the unread count in the navigation', function () {
    $owner = verifiedUser();
    $invitee = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->collectingOptions()->create();

    $this->actingAs($owner)->post(route('polls.invitations.store', $poll), ['invitee_ids' => [$invitee->getKey()]]);

    // The count is on the bell: capped in the badge, exact in the accessible label.
    $this->actingAs($invitee)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee(trans_choice('notifications.bell.with_unread', 1, ['count' => 1]));
});

it('reports the invitation in the poll activity log', function () {
    Notification::fake();

    $owner = verifiedUser();
    $invitee = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->collectingOptions()->create();

    $this->actingAs($owner)->post(route('polls.invitations.store', $poll), ['invitee_ids' => [$invitee->getKey()]]);

    $events = $poll->activityLogs()->pluck('event')->map(fn ($event): string => $event->value)->all();

    expect($events)->toContain('users_invited');
});

it('records that a ballot was preserved when access is revoked', function () {
    Notification::fake();

    $owner = verifiedUser();
    $invitee = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->voting()->create();
    $options = optionsFor($poll, ['Alpha', 'Beta']);
    $invitation = PollInvitation::factory()->create([
        'poll_id' => $poll->getKey(),
        'user_id' => $invitee->getKey(),
    ]);

    $this->actingAs($invitee)->post(route('poll.ballot.store', $poll), [
        'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
    ]);

    $this->actingAs($owner)->delete(route('polls.invitations.destroy', [
        'poll' => $poll,
        'invitation' => $invitation,
    ]));

    $entry = $poll->activityLogs()->where('event', 'invitation_revoked')->sole();

    expect($entry->metadata['ballot_preserved'])->toBeTrue()
        ->and($entry->metadata['user_id'])->toBe($invitee->getKey());
});

it('offers no invitation management on a public poll', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->publicVisibility()->collectingOptions()->create();

    $this->actingAs($owner)->get(route('polls.invitations.index', $poll))->assertForbidden();
    $this->actingAs($owner)
        ->post(route('polls.invitations.store', $poll), ['invitee_ids' => [verifiedUser()->getKey()]])
        ->assertForbidden();
});

it('searches people to invite without leaking more than a name and address', function () {
    $owner = verifiedUser();
    $target = verifiedUser(['name' => 'Beatriz Almeida', 'email' => 'beatriz@example.test']);

    $response = $this->actingAs($owner)
        ->getJson(route('users.search', ['term' => 'beatriz']));

    $response->assertSuccessful()
        ->assertJsonCount(1)
        ->assertJsonFragment(['id' => $target->getKey(), 'name' => 'Beatriz Almeida']);

    expect(array_keys($response->json()[0]))->toBe(['id', 'name', 'email']);
});

it('requires two characters before searching and never returns yourself', function () {
    $owner = verifiedUser(['name' => 'Aa Owner']);

    $this->actingAs($owner)->getJson(route('users.search', ['term' => 'a']))->assertUnprocessable();
    $this->actingAs($owner)->getJson(route('users.search', ['term' => 'Aa']))->assertJsonCount(0);
});

it('closes the people search to anyone not logged in', function () {
    verifiedUser(['name' => 'Beatriz Almeida']);

    $this->getJson(route('users.search', ['term' => 'beatriz']))->assertUnauthorized();
});

it('closes the people search to an unconfirmed account', function () {
    verifiedUser(['name' => 'Beatriz Almeida']);

    $this->actingAs(unverifiedUser())
        ->get(route('users.search', ['term' => 'beatriz']))
        ->assertRedirect(route('verification.notice'));
});
