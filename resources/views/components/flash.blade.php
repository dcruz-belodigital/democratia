@php
    $messages = collect([
        'success' => session('status'),
        'warning' => session('warning'),
        'danger' => session('error'),
        'info' => session('info'),
    ])->filter();
@endphp

@if ($messages->isNotEmpty())
    <div class="mb-6 space-y-3">
        @foreach ($messages as $variant => $message)
            <x-alert :variant="$variant" :title="__('app.flash.'.($variant === 'danger' ? 'error' : $variant))">
                {{ $message }}
            </x-alert>
        @endforeach
    </div>
@endif
