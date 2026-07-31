<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\NotificationView;
use App\Enums\NotificationCategory;
use App\Support\NotificationPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A person's own notifications.
 *
 * Every method scopes to `$request->user()->notifications()`, which is what makes
 * one account unable to read or mutate another's: somebody else's notification is
 * reported as missing rather than forbidden, because its existence is not this
 * reader's business either.
 */
class NotificationController
{
    public function __construct(private readonly NotificationPresenter $presenter) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $category = NotificationCategory::tryFromRequest($request->query('category'));
        $unreadOnly = $request->query('filter') === 'unread';

        $notifications = $user->notifications()
            ->when($category !== null, fn ($query) => $query->whereJsonContains('data->category', $category->value))
            ->when($unreadOnly, fn ($query) => $query->whereNull('read_at'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        /*
         * Opening this page deliberately does **not** mark anything read. A list that
         * clears itself the moment you glance at it cannot be used to keep track of
         * what still needs attention, so reading is always an explicit act — either
         * per item or through "mark all as read".
         */
        return view('notifications.index', [
            'notifications' => $notifications,
            'grouped' => $this->groupByDay($notifications->getCollection()),
            'category' => $category,
            'unreadOnly' => $unreadOnly,
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $this->ownedBy($request, $notification)->markAsRead();

        return back()->with('status', __('notifications.marked_read_one'));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', __('notifications.marked_all_read'));
    }

    public function destroy(Request $request, string $notification): RedirectResponse
    {
        $this->ownedBy($request, $notification)->delete();

        return back()->with('status', __('notifications.deleted'));
    }

    /**
     * Finds one of this reader's own notifications, or reports it missing.
     */
    private function ownedBy(Request $request, string $id): DatabaseNotification
    {
        /** @var DatabaseNotification|null $notification */
        $notification = $request->user()->notifications()->whereKey($id)->first();

        return $notification ?? throw new NotFoundHttpException;
    }

    /**
     * Groups a page of notifications under a day heading, so a long list reads as a
     * timeline rather than an undifferentiated stack.
     *
     * Grouped per page rather than across the whole history, because the page is what
     * is being rendered: a day straddling a page boundary appears under its heading
     * on both pages, which is the correct behaviour for a paginated view.
     *
     * @param  Collection<int, DatabaseNotification>  $notifications
     * @return Collection<string, Collection<int, NotificationView>>
     */
    private function groupByDay(Collection $notifications): Collection
    {
        return $notifications
            ->map(fn (DatabaseNotification $notification): NotificationView => $this->presenter->present($notification))
            ->groupBy(fn (NotificationView $view): string => $view->createdAt->isoFormat('LL'));
    }
}
