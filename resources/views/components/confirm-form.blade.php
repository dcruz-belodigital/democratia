@props([
    'action',
    'method' => 'POST',
    'label',
    'message',
    'variant' => 'danger',
    'size' => 'sm',
])

{{--
    Destructive submissions are confirmed through a native <dialog>, so focus
    trapping, Escape and the backdrop come from the platform. Without JavaScript
    the button submits directly, which is still authorised on the server.
--}}
<div x-data="confirmable" {{ $attributes->only('class') }}>
    <form x-ref="form" method="POST" action="{{ $action }}">
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif
        {{ $slot ?? '' }}

        <x-button
            :variant="$variant"
            :size="$size"
            type="submit"
            x-on:click.prevent="open()"
        >
            {{ $label }}
        </x-button>
    </form>

    <dialog
        x-ref="dialog"
        class="max-w-md rounded-xl border border-line bg-overlay p-6 text-ink shadow-overlay backdrop:bg-black/50"
    >
        <h2 class="text-base font-semibold">{{ __('app.confirm_dialog.title') }}</h2>
        <p class="mt-2 text-sm text-muted">{{ $message }}</p>

        <div class="mt-6 flex justify-end gap-2">
            <x-button type="button" variant="secondary" size="sm" x-on:click="close()">
                {{ __('app.actions.cancel') }}
            </x-button>
            <x-button type="button" :variant="$variant" size="sm" x-on:click="proceed()">
                {{ $label }}
            </x-button>
        </div>
    </dialog>
</div>
