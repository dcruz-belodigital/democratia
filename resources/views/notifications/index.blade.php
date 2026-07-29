<x-layouts.app :title="__('dashboard.notifications.title')">
    <x-page-header :heading="__('dashboard.notifications.heading')">
        <x-slot:actions>
            @if ($notifications->isNotEmpty())
                <form method="POST" action="{{ route('notifications.read') }}">
                    @csrf
                    <x-button type="submit" variant="secondary" size="sm">
                        {{ __('dashboard.notifications.mark_all_read') }}
                    </x-button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($notifications->isEmpty())
        <x-empty-state :message="__('dashboard.notifications.empty')" />
    @else
        <ul class="space-y-3">
            @foreach ($notifications as $notification)
                @php $payload = $notification->data; @endphp
                <li class="rounded-xl border border-line bg-raised p-5 shadow-card">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-medium">{{ $payload['title'] ?? '' }}</p>
                            <p class="mt-1 text-sm text-muted">{{ $payload['body'] ?? '' }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            @if ($notification->unread())
                                <x-badge variant="accent">{{ __('dashboard.notifications.unread') }}</x-badge>
                            @endif
                            <time class="text-xs text-subtle" datetime="{{ $notification->created_at->toIso8601String() }}">
                                {{ $notification->created_at->isoFormat('LLL') }}
                            </time>
                        </div>
                    </div>

                    @if (! empty($payload['url']))
                        <div class="mt-4">
                            <x-button :href="$payload['url']" variant="secondary" size="sm">
                                {{ $payload['action'] ?? __('app.actions.view') }}
                            </x-button>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>

        <div class="mt-6">{{ $notifications->links() }}</div>
    @endif
</x-layouts.app>
