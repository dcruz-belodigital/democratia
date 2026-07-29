{{--
    Democratia's pagination.

    It replaces the framework default for two reasons: the default is styled with
    hardcoded grey and blue utilities that ignore this application's semantic
    tokens, and it looks up bare translation keys such as `results`, which
    collide with this application's translation groups.
--}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('pagination.navigation') }}" class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-muted">
            {{ __('pagination.summary', [
                'first' => $paginator->firstItem() ?? 0,
                'last' => $paginator->lastItem() ?? 0,
                'total' => $paginator->total(),
            ]) }}
        </p>

        <ul class="flex flex-wrap items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span
                        aria-disabled="true"
                        class="inline-flex items-center rounded-md border border-line px-2.5 py-1.5 text-sm text-subtle"
                    >
                        {!! __('pagination.previous') !!}
                    </span>
                @else
                    <a
                        href="{{ $paginator->previousPageUrl() }}"
                        rel="prev"
                        class="inline-flex items-center rounded-md border border-line px-2.5 py-1.5 text-sm font-medium text-ink hover:bg-sunken"
                    >
                        {!! __('pagination.previous') !!}
                    </a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li>
                        <span aria-hidden="true" class="px-1.5 text-sm text-subtle">{{ $element }}</span>
                    </li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span
                                    aria-current="page"
                                    aria-label="{{ __('pagination.current', ['page' => $page]) }}"
                                    class="inline-flex items-center rounded-md bg-accent px-2.5 py-1.5 text-sm font-semibold text-accent-contrast"
                                >
                                    {{ $page }}
                                </span>
                            @else
                                <a
                                    href="{{ $url }}"
                                    aria-label="{{ __('pagination.goto', ['page' => $page]) }}"
                                    class="inline-flex items-center rounded-md border border-line px-2.5 py-1.5 text-sm text-ink hover:bg-sunken"
                                >
                                    {{ $page }}
                                </a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a
                        href="{{ $paginator->nextPageUrl() }}"
                        rel="next"
                        class="inline-flex items-center rounded-md border border-line px-2.5 py-1.5 text-sm font-medium text-ink hover:bg-sunken"
                    >
                        {!! __('pagination.next') !!}
                    </a>
                @else
                    <span
                        aria-disabled="true"
                        class="inline-flex items-center rounded-md border border-line px-2.5 py-1.5 text-sm text-subtle"
                    >
                        {!! __('pagination.next') !!}
                    </span>
                @endif
            </li>
        </ul>
    </nav>
@endif
