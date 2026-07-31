@props([
    'variant' => 'info',
    'title' => null,
    'dismissible' => false,
])

@php
    $palette = match ($variant) {
        'success' => 'border-success/40 bg-success-soft text-success-soft-ink',
        'warning' => 'border-warning/40 bg-warning-soft text-warning-soft-ink',
        'danger' => 'border-danger/40 bg-danger-soft text-danger-soft-ink',
        default => 'border-accent/40 bg-accent-soft text-accent-soft-ink',
    };

    $role = in_array($variant, ['danger', 'warning'], true) ? 'alert' : 'status';
@endphp

{{--
    `dismissible` is opt-in, and deliberately so: most alerts in the application are
    standing conditions, not messages. "Options become permanent once voting starts"
    and a list of validation errors describe the state of the page — closing one would
    hide something still true, and the reader would have no way to bring it back. Only
    the session flashes are closeable, because they report something that already
    happened and are gone on the next request anyway.

    The close button appears whether or not the script has loaded. That is the honest
    trade for a control whose whole job is convenience: the alternative is hiding it
    from readers with JavaScript, and the message clears itself on the next navigation
    regardless of which is true.
--}}
<div
    role="{{ $role }}"
    @if ($dismissible)
        x-data="dismissible"
        x-show="shown"
    @endif
    {{ $attributes->merge(['class' => 'rounded-lg border px-4 py-3 text-sm '.$palette]) }}
>
    {{--
        One flex item when there is nothing to dismiss, so an alert without a close
        button lays out exactly as it did before this row existed.
    --}}
    <div class="flex items-start gap-3">
        <div class="min-w-0 flex-1">
            @if ($title)
                <p class="font-semibold">{{ $title }}</p>
            @endif

            <div @class(['mt-1' => $title])>{{ $slot }}</div>
        </div>

        @if ($dismissible)
            <button
                type="button"
                x-on:click="dismiss()"
                aria-label="{{ __('app.flash.dismiss') }}"
                class="-my-1 -me-1.5 inline-flex size-8 shrink-0 items-center justify-center rounded-md opacity-70 transition-opacity hover:opacity-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
            >
                <x-icon name="close" class="size-4" />
            </button>
        @endif
    </div>
</div>
