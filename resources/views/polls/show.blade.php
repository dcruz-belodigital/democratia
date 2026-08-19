@inject('presenter', App\Support\PollCardPresenter::class)

<x-layouts.app :title="$poll->title" wide>
    <x-page-header :heading="$poll->title" :subheading="$poll->description">
        <x-slot:actions>
            @if ($canManage)
                <x-button :href="route('polls.edit', $poll)" variant="secondary" size="sm">
                    {{ __('app.actions.edit') }}
                </x-button>
            @endif
            @if ($canManageOptions)
                <x-button :href="route('polls.options.index', $poll)" variant="secondary" size="sm">
                    {{ __('options.manage_heading') }}
                </x-button>
            @endif
            @if ($canManageInvitations)
                <x-button :href="route('polls.invitations.index', $poll)" variant="secondary" size="sm">
                    {{ __('polls.invitations.title') }}
                </x-button>
            @endif
            @if ($canSeeResults)
                <x-button :href="route('polls.results.show', $poll)" size="sm">
                    {{ __('results.title') }}
                </x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    @unless ($poll->isOwnedBy(auth()->user()))
        <x-alert variant="warning" class="mb-6">{{ __('admin.polls.admin_notice') }}</x-alert>
    @endunless

    {{--
        Not dismissible, because it is not a message about something that happened —
        it is the standing condition of everything below it. Closing it would hide
        something still true, and every control on this page is refused while it is.
    --}}
    @if ($poll->trashed())
        <x-alert variant="warning" class="mb-6" :title="__('polls.archive.banner_title')">
            {{ __('polls.archive.banner', ['date' => $poll->archived_at->setTimezone($poll->timezone)->isoFormat('LLL')]) }}
        </x-alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-card>
                <div class="flex flex-wrap items-center gap-2">
                    <x-poll-status-badge :status="$poll->status" />
                    <x-badge>{{ $poll->visibility->label() }}</x-badge>
                    <x-badge>{{ $poll->voting_method->label() }}</x-badge>
                    <x-badge>{{ $poll->option_mode->label() }}</x-badge>
                </div>

                <p class="mt-4 text-sm text-muted">{{ $poll->status->description() }}</p>

                @if ($label = $presenter->scheduleLabel($poll))
                    <p class="mt-3 text-sm">{{ $label }}</p>
                @endif

                @if ($deadline = $presenter->nextDeadline($poll))
                    <p class="mt-1 text-xs text-subtle">
                        <span class="font-medium">{{ __('polls.card.next_deadline') }}:</span>
                        <x-countdown :deadline="$deadline" />
                    </p>
                @endif

                <p class="mt-3 text-xs text-subtle">
                    {{ __('polls.schedule.timezone_note', ['timezone' => $poll->timezone]) }}
                </p>
            </x-card>

            <x-card :title="__('polls.show.link_title')">
                <p class="mb-3 text-sm text-muted">
                    {{ $poll->isPublic() ? __('polls.show.link_note') : __('polls.show.link_private_note') }}
                </p>

                <x-copy-link :url="route('poll.show', $poll)" />

                @if ($canRegenerateLink)
                    <div class="mt-4">
                        <x-confirm-form
                            :action="route('polls.public-id.update', $poll)"
                            :label="__('polls.show.regenerate_link')"
                            :message="__('polls.show.regenerate_confirm')"
                            variant="secondary"
                        />
                    </div>
                @endif
            </x-card>

            {{-- The review summary belongs immediately above the publish action. --}}
            @if ($poll->status === App\Enums\PollStatus::Draft)
                <x-poll-review :poll="$poll" />
            @endif

            @if ($transitions !== [])
                <x-card :title="__('polls.show.lifecycle_title')">
                    <div class="flex flex-wrap gap-2">
                        @foreach ($transitions as $transition)
                            <x-confirm-form
                                :action="route('polls.transitions.store', ['poll' => $poll, 'transition' => $transition->value])"
                                :label="$transition->label()"
                                :message="$transition->confirmation()"
                                :variant="$transition->isDestructive() ? 'danger' : 'secondary'"
                            />
                        @endforeach
                    </div>
                </x-card>
            @endif

            <x-card :title="__('polls.show.activity_title')">
                @if ($poll->activityLogs->isEmpty())
                    <x-empty-state :message="__('polls.show.activity_empty')" />
                @else
                    <ol class="divide-y divide-line text-sm">
                        @foreach ($poll->activityLogs as $entry)
                            <li class="flex flex-wrap items-baseline justify-between gap-2 py-2.5">
                                <span>{{ $entry->event->label() }}</span>
                                <span class="text-xs text-subtle">
                                    {{ $entry->actor?->name ?? __('app.misc.anonymous') }}
                                    ·
                                    <time datetime="{{ $entry->created_at->toIso8601String() }}">
                                        {{ $presenter->formatted($poll, Carbon\CarbonImmutable::instance($entry->created_at)) }}
                                    </time>
                                </span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-card>
        </div>

        <div class="space-y-6">
            <x-card>
                {{--
                    Turnout changes while a poll runs, so it carries its own refresh.
                    Counts only — never what anybody chose.
                --}}
                <x-refresh-region
                    :url="route('poll.fragments.participation', $poll)"
                    :label="__('refresh.participation')"
                    :heading="__('polls.show.participation_title')"
                >
                    @include('polls.fragments.participation', ['poll' => $poll, 'summary' => $summary])
                </x-refresh-region>

                <p class="mt-4 text-xs text-subtle">{{ __('polls.show.participation_note') }}</p>
            </x-card>

            @if ($poll->instructions)
                <x-card :title="__('polls.fields.instructions')">
                    <p class="text-sm whitespace-pre-line text-muted">{{ $poll->instructions }}</p>
                </x-card>
            @endif

            @if ($canArchive || $canRestore || $canPurge)
                <x-card :title="__('polls.show.danger_title')">
                    @if ($canArchive)
                        <p class="mb-4 text-sm text-muted">{{ __('polls.archive.note') }}</p>

                        <x-confirm-form
                            :action="route('polls.archive', $poll)"
                            method="DELETE"
                            :label="__('polls.archive.action')"
                            :message="__('polls.archive.confirm')"
                            variant="secondary"
                        />
                    @endif

                    @if ($canRestore)
                        <p class="mb-4 text-sm text-muted">{{ __('polls.archive.restore_note') }}</p>

                        <x-confirm-form
                            :action="route('polls.restore', $poll)"
                            :label="__('polls.archive.restore_action')"
                            :message="__('polls.archive.restore_confirm')"
                            variant="secondary"
                        />
                    @endif

                    {{--
                        Only an administrator reaches this, and never the owner on their
                        own poll: erasing votes other people cast is not one person's
                        decision. The counts above this card are the point of showing it
                        here rather than as a button on a list — an irreversible action
                        should be taken while looking at what it destroys.
                    --}}
                    @if ($canPurge)
                        <div @class(['mt-6 border-t border-line pt-6' => $canRestore])>
                            <p class="mb-4 text-sm text-muted">{{ __('polls.archive.purge_note') }}</p>

                            <x-confirm-form
                                :action="route('polls.purge', $poll)"
                                method="DELETE"
                                :label="__('polls.archive.purge_action')"
                                :message="__('polls.archive.purge_confirm', [
                                    'ballots' => $summary['ballots'],
                                    'title' => $poll->title,
                                ])"
                            />
                        </div>
                    @endif
                </x-card>
            @endif
        </div>
    </div>
</x-layouts.app>
