@props([
    'sentences' => [],
    'destructive' => false,
    'form',
])

{{--
    The consequences of a settings change that would move the poll to another
    phase, shown after the owner pressed save and before anything was written.

    The dialog is rendered `open`, so it is a readable panel in the page whether or
    not the script loaded, and the Alpine component upgrades it to a modal when it
    can. The two are styled apart with `:not(:modal)`: a non-modal dialog is
    absolutely positioned by the user agent, which is wrong for something sitting in
    the page flow, and a modal one is centred by the platform and must be left alone.

    Confirming needs no script either. The button is outside the form and reaches it
    by `form=`, which is what lets a plain HTML submission carry `confirmed` from
    here.
--}}
<div x-data="pollUpdateConfirmation">
    <dialog
        open
        x-ref="dialog"
        aria-labelledby="poll-impact-heading"
        class="w-full max-w-lg rounded-xl border border-line bg-overlay p-6 text-ink shadow-overlay backdrop:bg-black/50 [&:not(:modal)]:static [&:not(:modal)]:mb-6 [&:not(:modal)]:max-w-none"
    >
        <h2 id="poll-impact-heading" class="text-base font-semibold">
            {{ __('polls.impact.heading') }}
        </h2>

        <p class="mt-2 text-sm text-muted">{{ __('polls.impact.intro') }}</p>

        <ul class="mt-4 space-y-2 text-sm">
            @foreach ($sentences as $sentence)
                <li class="flex gap-2">
                    <span aria-hidden="true" class="mt-2 size-1.5 shrink-0 rounded-full bg-current opacity-40"></span>
                    <span>{{ $sentence }}</span>
                </li>
            @endforeach
        </ul>

        @if ($destructive)
            <p class="mt-4 rounded-lg border border-danger/40 bg-danger-soft px-3 py-2 text-sm font-medium text-danger-soft-ink">
                {{ __('polls.impact.irreversible') }}
            </p>
        @endif

        <div class="mt-6 flex flex-wrap justify-end gap-2">
            {{--
                Hidden until Alpine is running: without it there is no modal to
                close, and a control that does nothing is worse than no control.
            --}}
            <x-button type="button" variant="secondary" size="sm" x-cloak x-on:click="close()">
                {{ __('polls.impact.keep_editing') }}
            </x-button>

            <x-button
                type="submit"
                :variant="$destructive ? 'danger' : 'primary'"
                size="sm"
                :form="$form"
                name="confirmed"
                value="1"
            >
                {{ __('polls.impact.confirm') }}
            </x-button>
        </div>
    </dialog>
</div>
