@props(['href' => null])

<a
    href="{{ $href ?? route('home') }}"
    {{ $attributes->merge(['class' => 'group inline-flex items-baseline gap-1.5 rounded-md text-lg font-semibold tracking-tight']) }}
>
    <span aria-hidden="true" class="h-2.5 w-2.5 translate-y-[-1px] rounded-full bg-accent"></span>
    <span>{{ config('app.name') }}</span>
</a>
