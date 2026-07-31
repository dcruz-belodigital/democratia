@php
    $queued = app(App\Support\FlashNotifications::class)->queued();
@endphp

@if ($queued !== [])
    {{--
        Temporary on-screen notifications for things the reader just caused.

        **It is an overlay, not layout.** `fixed` with `pointer-events-none` on the
        container: the page beneath is unmoved and still clickable everywhere the
        cards are not, so nothing reflows when one appears or leaves.

        **It does not steal focus.** `aria-live="polite"` and `aria-atomic="false"`
        mean a screen reader finishes its sentence and then reads the new card. Focus
        stays wherever the reader put it — which matters because these appear *after*
        an action, often while the reader is already reading something else.

        **It respects reduced motion.** Every transition is `motion-safe`, so a
        reduced-motion preference gets appearance and disappearance with no movement.

        Each card dismisses itself after five seconds, pauses that countdown while
        hovered or focused, and has a close button that removes it immediately.

        The text is already translated — it is put into the session by
        App\Support\FlashNotifications, which renders through NotificationPresenter.
        Nothing here builds a sentence.
    --}}
    <div
        aria-live="polite"
        aria-atomic="false"
        class="pointer-events-none fixed inset-x-0 top-0 z-50 flex flex-col items-center gap-2 p-4 sm:inset-x-auto sm:right-0 sm:items-end sm:p-6"
    >
        @foreach ($queued as $index => $notification)
            @php
                $variant = $notification['variant'] ?? 'info';
                $palette = match ($variant) {
                    'achievement' => 'border-accent bg-accent-soft text-accent-soft-ink',
                    'points' => 'border-success bg-success-soft text-success-soft-ink',
                    'success' => 'border-success bg-success-soft text-success-soft-ink',
                    'warning' => 'border-warning bg-warning-soft text-warning-soft-ink',
                    'error' => 'border-danger bg-danger-soft text-danger-soft-ink',
                    default => 'border-line bg-overlay text-ink',
                };
            @endphp

            <div
                data-flash-notification
                x-data="flashNotification"
                x-show="shown"
                x-cloak
                x-on:mouseenter="hold()"
                x-on:mouseleave="release()"
                x-on:focusin="hold()"
                x-on:focusout="release()"
                x-transition.motion-safe.opacity.duration.200ms
                role="status"
                class="pointer-events-auto w-full max-w-sm rounded-xl border p-4 shadow-overlay {{ $palette }}"
            >
                <div class="flex items-start gap-3">
                    <x-icon :name="$notification['icon'] ?? 'alert'" class="mt-0.5 size-5 shrink-0" />

                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold">{{ $notification['title'] }}</p>

                        @if (! empty($notification['body']))
                            <p class="mt-1 text-sm opacity-90">{{ $notification['body'] }}</p>
                        @endif

                        @if (! empty($notification['url']))
                            <a
                                href="{{ $notification['url'] }}"
                                class="mt-2 inline-flex min-h-9 items-center text-sm font-semibold underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
                            >
                                {{ $notification['action'] ?? __('app.actions.view') }}
                            </a>
                        @endif
                    </div>

                    <button
                        type="button"
                        x-on:click="dismiss()"
                        aria-label="{{ __('notifications.dismiss') }}"
                        class="-m-1 inline-flex size-9 shrink-0 items-center justify-center rounded-lg opacity-70 hover:opacity-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
                    >
                        <x-icon name="close" class="size-4" />
                    </button>
                </div>
            </div>
        @endforeach
    </div>
@endif
