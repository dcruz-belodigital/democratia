<x-layouts.app :title="__('polls.index.title')" wide>
    <x-page-header :heading="__('polls.index.heading')" :subheading="__('polls.index.subheading')">
        <x-slot:actions>
            <x-button :href="route('polls.create')">{{ __('app.nav.create_poll') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" action="{{ route('polls.index') }}" class="mb-6 rounded-xl border border-line bg-raised p-4">
        <fieldset class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <legend class="sr-only">{{ __('dashboard.filters.heading') }}</legend>

            <div>
                <label for="filter-scope" class="mb-1 block text-xs font-medium text-muted">{{ __('dashboard.filters.scope') }}</label>
                <x-form.select id="filter-scope" name="scope">
                    <option value="">{{ __('dashboard.filters.scope_all') }}</option>
                    @foreach (['owned', 'invited', 'participated'] as $scope)
                        <option value="{{ $scope }}" @selected(request('scope') === $scope)>
                            {{ __('dashboard.filters.scope_'.$scope) }}
                        </option>
                    @endforeach

                    {{-- Admin-only, and re-checked by the policy inside the query. --}}
                    @can('viewAll', App\Models\Poll::class)
                        @php $platformScope = App\Queries\Polls\PollIndexQuery::SCOPE_ALL; @endphp
                        <option value="{{ $platformScope }}" @selected(request('scope') === $platformScope)>
                            {{ __('admin.polls.all_scope') }}
                        </option>
                    @endcan
                </x-form.select>
            </div>

            <div>
                <label for="filter-status" class="mb-1 block text-xs font-medium text-muted">{{ __('dashboard.filters.status') }}</label>
                <x-form.select id="filter-status" name="status">
                    <option value="">{{ __('dashboard.filters.status_any') }}</option>
                    @foreach (App\Enums\PollStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </x-form.select>
            </div>

            <div>
                <label for="filter-method" class="mb-1 block text-xs font-medium text-muted">{{ __('dashboard.filters.method') }}</label>
                <x-form.select id="filter-method" name="method">
                    <option value="">{{ __('dashboard.filters.method_any') }}</option>
                    @foreach (App\Enums\VotingMethod::cases() as $method)
                        <option value="{{ $method->value }}" @selected(request('method') === $method->value)>
                            {{ $method->label() }}
                        </option>
                    @endforeach
                </x-form.select>
            </div>

            <div>
                <label for="filter-visibility" class="mb-1 block text-xs font-medium text-muted">{{ __('dashboard.filters.visibility') }}</label>
                <x-form.select id="filter-visibility" name="visibility">
                    <option value="">{{ __('dashboard.filters.visibility_any') }}</option>
                    @foreach (App\Enums\PollVisibility::cases() as $visibility)
                        <option value="{{ $visibility->value }}" @selected(request('visibility') === $visibility->value)>
                            {{ $visibility->label() }}
                        </option>
                    @endforeach
                </x-form.select>
            </div>

            <div>
                <label for="filter-term" class="mb-1 block text-xs font-medium text-muted">{{ __('dashboard.filters.search') }}</label>
                <x-form.input id="filter-term" name="term" :value="request('term')" maxlength="160" />
            </div>
        </fieldset>

        <div class="mt-3 flex items-center gap-2">
            <x-button type="submit" size="sm">{{ __('app.actions.filter') }}</x-button>
            <x-button :href="route('polls.index')" variant="ghost" size="sm">{{ __('app.actions.clear') }}</x-button>
            <p class="ml-auto text-xs text-muted">
                {{ trans_choice('dashboard.filters.results_count', $polls->total(), ['count' => $polls->total()]) }}
            </p>
        </div>
    </form>

    @if ($polls->isEmpty())
        <x-empty-state :message="__('polls.index.empty')">
            <x-slot:action>
                <x-button :href="route('polls.create')" size="sm">{{ __('polls.index.empty_action') }}</x-button>
            </x-slot:action>
        </x-empty-state>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($polls as $poll)
                <x-poll-card :poll="$poll" />
            @endforeach
        </div>

        <div class="mt-6">{{ $polls->links() }}</div>
    @endif
</x-layouts.app>
