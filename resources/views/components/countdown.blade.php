@props(['deadline'])

{{-- Progressive enhancement: the absolute deadline is always rendered as text. --}}
<span
    x-data="countdown"
    data-deadline="{{ $deadline->toIso8601String() }}"
    data-label-day="{{ __('app.countdown.day') }}"
    data-label-hour="{{ __('app.countdown.hour') }}"
    data-label-minute="{{ __('app.countdown.minute') }}"
    data-label-second="{{ __('app.countdown.second') }}"
    data-label-elapsed="{{ __('app.countdown.elapsed') }}"
    {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 text-xs font-medium tabular-nums text-muted']) }}
>
    <span class="sr-only">{{ __('app.countdown.label') }}:</span>
    <span x-text="remaining" aria-live="polite">{{ $deadline->diffForHumans() }}</span>
</span>
