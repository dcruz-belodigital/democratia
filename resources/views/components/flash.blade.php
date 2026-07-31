@php
    $messages = collect([
        'success' => session('status'),
        'warning' => session('warning'),
        'danger' => session('error'),
        'info' => session('info'),
    ])->filter();
@endphp

{{--
    Each message carries its own bottom margin, and there is no wrapper holding them.

    That is the whole reason this is not a `space-y-3` container with `mb-6`: a wrapper
    keeps its own margin once every alert inside it is hidden, so closing the last
    message left a 24px band of nothing above the page title — near enough to right to
    look like a rendering fault rather than a decision. Margins on the alerts themselves
    disappear with them, because a `display: none` element contributes no spacing at
    all. Dismissing everything now leaves exactly what an unflashed page has: nothing.
--}}
@foreach ($messages as $variant => $message)
    {{-- Closeable: it reports something that already happened, and the reader
         may well want it out of the way before reading the page under it. --}}
    <x-alert
        :variant="$variant"
        :title="__('app.flash.'.($variant === 'danger' ? 'error' : $variant))"
        dismissible
        class="mb-6"
    >
        {{ $message }}
    </x-alert>
@endforeach
