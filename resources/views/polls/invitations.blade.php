<x-layouts.app :title="__('polls.invitations.title')">
    <x-page-header :heading="__('polls.invitations.heading')" :subheading="__('polls.invitations.subheading')">
        <x-slot:actions>
            <x-button :href="route('polls.show', $poll)" variant="secondary" size="sm">
                {{ __('app.actions.back') }}
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <x-validation-errors />

    <div class="space-y-6">
        <x-card>
            <form method="POST" action="{{ route('polls.invitations.store', $poll) }}" class="space-y-4">
                @csrf
                <x-invitee-picker />
                <x-button type="submit">{{ __('polls.invitations.invite') }}</x-button>
            </form>
        </x-card>

        <x-card :title="__('polls.invitations.title')" :subtitle="__('polls.invitations.ballot_kept_note')">
            @if ($invitations->isEmpty())
                <x-empty-state :message="__('polls.invitations.none_invited')" />
            @else
                <ul class="divide-y divide-line">
                    @foreach ($invitations as $invitation)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <p class="truncate font-medium">{{ $invitation->user->name }}</p>
                                <p class="truncate text-xs text-muted">{{ $invitation->user->email }}</p>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <x-badge :variant="$invitation->grantsAccess() ? 'accent' : 'danger'">
                                    {{ $invitation->status->label() }}
                                </x-badge>

                                @if ($invitation->grantsAccess())
                                    <x-confirm-form
                                        :action="route('polls.invitations.destroy', ['poll' => $poll, 'invitation' => $invitation])"
                                        method="DELETE"
                                        :label="__('polls.invitations.revoke')"
                                        :message="__('polls.invitations.revoke_confirm')"
                                    />
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-6">{{ $invitations->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
