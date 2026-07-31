<x-layouts.app :title="__('notifications.title')">
    <x-page-header :heading="__('notifications.heading')" :subheading="__('notifications.subheading')">
        <x-slot:actions>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read') }}">
                    @csrf
                    <x-button type="submit" variant="secondary" size="sm">
                        {{ __('notifications.mark_all_read') }}
                    </x-button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-5">
        {{--
            Filters as links, so a filtered view is shareable and the back button
            behaves. All of the state is in the query string.
        --}}
        @php
            $tabs = [
                ['label' => __('notifications.all'), 'query' => [], 'active' => $category === null && ! $unreadOnly, 'badge' => null],
                ['label' => __('notifications.unread'), 'query' => ['filter' => 'unread'], 'active' => $unreadOnly && $category === null, 'badge' => $unreadCount],
            ];

            foreach (App\Enums\NotificationCategory::cases() as $candidate) {
                $tabs[] = [
                    'label' => $candidate->label(),
                    'query' => ['category' => $candidate->value],
                    'active' => $category === $candidate,
                    'badge' => null,
                ];
            }
        @endphp

        <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ __('notifications.filters') }}">
            @foreach ($tabs as $tab)
                <a
                    href="{{ route('notifications.index', $tab['query']) }}"
                    aria-current="{{ $tab['active'] ? 'page' : 'false' }}"
                    @class([
                        'inline-flex min-h-9 items-center rounded-lg px-3 text-sm font-medium',
                        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus',
                        'bg-accent-soft text-accent-soft-ink' => $tab['active'],
                        'text-muted hover:bg-sunken hover:text-ink' => ! $tab['active'],
                    ])
                >
                    {{ $tab['label'] }}
                    @if ($tab['badge'])
                        <span class="ml-1.5 tabular-nums">({{ number_format($tab['badge']) }})</span>
                    @endif
                </a>
            @endforeach
        </div>

        @if ($notifications->isEmpty())
            <x-empty-state
                :message="$unreadOnly || $category !== null
                    ? __('notifications.empty_filtered')
                    : __('notifications.empty')"
            >
                @if ($unreadOnly || $category !== null)
                    <x-slot:action>
                        <x-button :href="route('notifications.index')" variant="secondary">
                            {{ __('common.actions.clear_filters') }}
                        </x-button>
                    </x-slot:action>
                @endif
            </x-empty-state>
        @else
            {{-- Grouped by day, so a long history reads as a timeline. --}}
            @foreach ($grouped as $day => $items)
                <section>
                    <h2 class="mb-2 text-xs font-semibold tracking-wide text-muted uppercase">{{ $day }}</h2>

                    <ul class="space-y-2">
                        @foreach ($items as $notification)
                            <li
                                @class([
                                    'rounded-xl bg-raised p-4 shadow-card sm:p-5',
                                    // Unread is marked by a left edge and by weight, not by
                                    // colour alone — and stays calm rather than shouting.
                                    'border border-line border-l-2 border-l-accent' => $notification->isUnread,
                                    'border border-line' => ! $notification->isUnread,
                                ])
                            >
                                <div class="flex items-start gap-3">
                                    <x-icon :name="$notification->icon()" class="mt-0.5 size-5 shrink-0 text-muted" />

                                    <div class="min-w-0 flex-1">
                                        {{--
                                            Dismissing sits in the corner, where a reader
                                            looks for it, rather than at the end of a row of
                                            text buttons. It is a real form rather than a
                                            client-side hide: the notification is deleted, and
                                            a reload must not bring it back.
                                        --}}
                                        <form
                                            method="POST"
                                            action="{{ route('notifications.destroy', $notification->id) }}"
                                            class="float-end -me-1.5 -mt-1.5 ms-2"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                title="{{ __('notifications.delete') }}"
                                                class="inline-flex size-9 items-center justify-center rounded-lg text-subtle hover:bg-sunken hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
                                            >
                                                <x-icon name="close" class="size-4" />
                                                <span class="sr-only">{{ __('notifications.delete') }}</span>
                                            </button>
                                        </form>

                                        <div class="flex flex-wrap items-center gap-2">
                                            <p @class(['text-sm', 'font-semibold' => $notification->isUnread, 'font-medium' => ! $notification->isUnread])>
                                                {{ $notification->title }}
                                            </p>

                                            @if ($notification->isUnread)
                                                <x-badge variant="accent">{{ __('notifications.unread') }}</x-badge>
                                            @endif
                                        </div>

                                        @if ($notification->body !== '')
                                            <p class="mt-1 text-sm text-muted">{{ $notification->body }}</p>
                                        @endif

                                        <p class="mt-1.5 text-xs text-subtle">
                                            <time datetime="{{ $notification->createdAt->toIso8601String() }}">
                                                {{ $notification->createdAt->isoFormat('LT') }}
                                            </time>
                                        </p>

                                        <div class="mt-3 flex flex-wrap items-center gap-2">
                                            {{--
                                                One primary action per item. The link to the
                                                thing itself is simply absent when that thing
                                                no longer exists.
                                            --}}
                                            @if ($notification->url !== null)
                                                <x-button :href="$notification->url" variant="secondary" size="sm">
                                                    {{ $notification->actionLabel ?? __('app.actions.view') }}
                                                </x-button>
                                            @endif

                                            @if ($notification->isUnread)
                                                <form
                                                    method="POST"
                                                    action="{{ route('notifications.read.one', $notification->id) }}"
                                                >
                                                    @csrf
                                                    <x-button type="submit" variant="ghost" size="sm">
                                                        {{ __('notifications.mark_read') }}
                                                    </x-button>
                                                </form>
                                            @endif

                                        </div>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach

            @if ($notifications->hasPages())
                <div>{{ $notifications->links() }}</div>
            @endif
        @endif

        <p class="text-xs text-subtle">{{ __('notifications.retention_note') }}</p>
    </div>
</x-layouts.app>
