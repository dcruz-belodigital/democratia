@props(['chosen' => []])

{{--
    Searchable invitation selector. Everything it produces is a list of user ids
    that the form request validates against the users table, so a hand-crafted
    payload gains nothing.
--}}
<div
    x-data="userSearch"
    data-endpoint="{{ route('users.search') }}"
    data-min-chars="2"
    data-chosen="{{ json_encode(array_values($chosen)) }}"
    class="space-y-3"
>
    <div>
        <label for="invitee-search" class="block text-sm font-medium">{{ __('polls.fields.invitees') }}</label>
        <p class="mt-1 text-xs text-muted">{{ __('polls.fields.invitees_help') }}</p>
        <input
            id="invitee-search"
            type="search"
            autocomplete="off"
            x-model="term"
            x-on:input="onInput()"
            placeholder="{{ __('polls.invitations.search_placeholder') }}"
            aria-describedby="invitee-search-hint"
            class="mt-2 block w-full rounded-md border border-line bg-raised px-3 py-2 text-sm text-ink placeholder:text-subtle"
        >
        <p id="invitee-search-hint" class="mt-1 text-xs text-subtle">{{ __('polls.invitations.search_hint') }}</p>
    </div>

    <p x-show="searching" x-cloak class="text-xs text-muted">{{ __('app.misc.loading') }}</p>

    <ul x-show="results.length > 0" x-cloak class="divide-y divide-line rounded-lg border border-line" role="listbox">
        <template x-for="person in results" :key="person.id">
            <li class="flex items-center justify-between gap-3 p-2.5">
                <span class="min-w-0 text-sm">
                    <span class="block truncate font-medium" x-text="person.name"></span>
                    <span class="block truncate text-xs text-muted" x-text="person.email"></span>
                </span>
                <button
                    type="button"
                    x-on:click="choose(person)"
                    x-bind:disabled="isChosen(person.id)"
                    class="shrink-0 rounded-md border border-line px-2.5 py-1 text-xs font-semibold disabled:opacity-50"
                >
                    <span x-show="! isChosen(person.id)">{{ __('polls.invitations.invite') }}</span>
                    <span x-show="isChosen(person.id)" x-cloak>{{ __('polls.invitations.already_invited') }}</span>
                </button>
            </li>
        </template>
    </ul>

    <p x-show="searched && results.length === 0 && ! searching" x-cloak class="text-xs text-muted">
        {{ __('app.misc.no_results') }}
    </p>

    <div>
        <p class="text-xs font-medium text-muted">{{ __('polls.invitations.selected') }}</p>
        <ul class="mt-2 flex flex-wrap gap-2">
            <template x-for="person in chosen" :key="person.id">
                <li class="inline-flex items-center gap-2 rounded-full bg-accent-soft px-3 py-1 text-xs text-accent-soft-ink">
                    <span x-text="person.name"></span>
                    <input type="hidden" name="invitee_ids[]" x-bind:value="person.id">
                    <button
                        type="button"
                        x-on:click="drop(person.id)"
                        class="font-semibold"
                        x-bind:aria-label="'{{ __('polls.invitations.remove_selection') }}: ' + person.name"
                    >
                        <span aria-hidden="true">&times;</span>
                    </button>
                </li>
            </template>
        </ul>

        {{-- Without JavaScript the already-invited list still submits unchanged. --}}
        <noscript>
            @foreach ($chosen as $person)
                <input type="hidden" name="invitee_ids[]" value="{{ $person['id'] }}">
            @endforeach
        </noscript>
    </div>
</div>
