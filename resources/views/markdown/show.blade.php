{{--
    The single view behind both the documentation and the changelog.

    Sharing one template is what keeps the two pages identical in structure and
    styling: the only difference between them is which collection was loaded.
--}}
@php
    $groups = $sections ?? collect(['' => $pages]);
@endphp

<x-layouts.app :title="$page->displayTitle().' — '.$collection->label()" wide>
    <div class="lg:grid lg:grid-cols-[16rem_minmax(0,1fr)] lg:gap-10">
        {{-- Sidebar --}}
        <div class="mb-8 lg:mb-0">
            {{--
                The sticky column scrolls itself.

                A sidebar taller than the viewport was previously reachable only by scrolling the
                *article*: `sticky` pins the column at the top of the screen, so everything past
                the fold stayed there — the last few pages of the manual could not be reached
                from the top of a page at all. Bounding the column to the viewport and giving the
                list its own overflow puts every page within reach wherever the article happens
                to be scrolled to.

                Only the list scrolls. The collection heading and the filter box stay where they
                are, so filtering cannot push its own results out of sight, and `overscroll-contain`
                stops a flick past the end of the list carrying on into the article behind it.

                All of it is `lg:`-gated, because below that width the sidebar is an ordinary
                block above the article and has nothing to stick to.
            --}}
            <div x-data="markdownNav" class="lg:sticky lg:top-6 lg:flex lg:max-h-[calc(100dvh-3rem)] lg:flex-col">
                <div class="mb-4">
                    <p class="text-xs font-semibold tracking-wide text-muted uppercase">
                        {{ $collection->label() }}
                    </p>
                    <p class="mt-1 text-xs text-subtle">{{ $collection->description() }}</p>
                </div>

                @if ($pages->count() > 4)
                    <div class="mb-3">
                        <label for="markdown-filter" class="sr-only">{{ __('docs.nav.filter') }}</label>
                        <input
                            id="markdown-filter"
                            type="search"
                            autocomplete="off"
                            x-model="term"
                            placeholder="{{ __('docs.nav.filter') }}"
                            class="block w-full rounded-md border border-line bg-raised px-3 py-1.5 text-sm text-ink placeholder:text-subtle"
                        >
                    </div>
                @endif

                <nav
                    aria-label="{{ $collection->label() }}"
                    class="space-y-5 lg:min-h-0 lg:flex-1 lg:overflow-y-auto lg:overscroll-contain lg:pr-2"
                >
                    @foreach ($groups as $sectionTitle => $sectionPages)
                        <div data-nav-group>
                            @if ($sectionTitle !== '')
                                <p
                                    data-nav-heading
                                    class="mb-1.5 text-xs font-semibold tracking-wide text-subtle uppercase"
                                >
                                    {{ $sectionTitle }}
                                </p>
                            @endif

                            <ul class="space-y-0.5">
                                @foreach ($sectionPages as $link)
                                    @php $isCurrent = $link->slug === $page->slug; @endphp
                                    <li data-nav-item data-nav-title="{{ Str::lower($link->displayTitle()) }}">
                                        <a
                                            href="{{ route($collection->pageRoute(), $link->slug) }}"
                                            @if ($isCurrent) aria-current="page" @endif
                                            @class([
                                                'block rounded-md px-2.5 py-1.5 text-sm' => true,
                                                'bg-accent-soft font-medium text-accent-soft-ink' => $isCurrent,
                                                'text-muted hover:bg-sunken hover:text-ink' => ! $isCurrent,
                                            ])
                                        >
                                            {{ $link->displayTitle() }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach

                    <p x-show="noMatches" x-cloak class="px-2.5 text-sm text-muted">
                        {{ __('app.misc.no_results') }}
                    </p>
                </nav>

                <div class="mt-6 border-t border-line pt-4 lg:shrink-0">
                    <a
                        href="{{ route($collection === App\Enums\MarkdownCollection::Documentation
                            ? 'changelog.index'
                            : 'docs.index') }}"
                        class="text-sm text-accent underline underline-offset-4"
                    >
                        {{ $collection === App\Enums\MarkdownCollection::Documentation
                            ? __('docs.collections.changelog.label')
                            : __('docs.collections.documentation.label') }}
                    </a>
                </div>
            </div>
        </div>

        {{-- Content --}}
        <div class="min-w-0 xl:grid xl:grid-cols-[minmax(0,1fr)_13rem] xl:gap-10">
            <article class="min-w-0">
                <header class="mb-8 border-b border-line pb-6">
                    @if ($page->section)
                        <p class="text-xs font-semibold tracking-wide text-accent uppercase">{{ $page->section }}</p>
                    @endif

                    <h1 class="mt-1 text-3xl font-semibold tracking-tight">{{ $page->displayTitle() }}</h1>

                    @if ($page->summary)
                        <p class="mt-3 max-w-2xl text-base text-muted">{{ $page->summary }}</p>
                    @endif
                </header>

                @if ($page->isFallbackLocale)
                    <x-alert variant="warning" class="mb-8">{{ __('docs.fallback_notice') }}</x-alert>
                @endif

                {{--
                    Trusted output: the source is a file in this repository and the
                    converter is configured to strip any raw HTML it contains.
                --}}
                <div class="prose">{!! $page->html !!}</div>

                @if ($previous || $next)
                    <nav aria-label="{{ __('docs.nav.pagination') }}" class="mt-12 grid gap-3 border-t border-line pt-6 sm:grid-cols-2">
                        @if ($previous)
                            <a
                                href="{{ route($collection->pageRoute(), $previous->slug) }}"
                                rel="prev"
                                class="rounded-lg border border-line bg-raised p-4 hover:bg-sunken"
                            >
                                <span class="block text-xs text-muted">{{ __('docs.nav.previous') }}</span>
                                <span class="mt-0.5 block font-medium">{{ $previous->displayTitle() }}</span>
                            </a>
                        @else
                            <span></span>
                        @endif

                        @if ($next)
                            <a
                                href="{{ route($collection->pageRoute(), $next->slug) }}"
                                rel="next"
                                class="rounded-lg border border-line bg-raised p-4 text-right hover:bg-sunken sm:col-start-2"
                            >
                                <span class="block text-xs text-muted">{{ __('docs.nav.next') }}</span>
                                <span class="mt-0.5 block font-medium">{{ $next->displayTitle() }}</span>
                            </a>
                        @endif
                    </nav>
                @endif
            </article>

            {{-- On this page --}}
            @if (count($page->headings) > 1)
                <aside class="mt-10 xl:mt-0">
                    <div class="xl:sticky xl:top-6 xl:max-h-[calc(100dvh-3rem)] xl:overflow-y-auto xl:overscroll-contain xl:pr-2">
                        <p class="mb-2 text-xs font-semibold tracking-wide text-muted uppercase">
                            {{ __('docs.nav.on_this_page') }}
                        </p>

                        <nav aria-label="{{ __('docs.nav.on_this_page') }}">
                            <ul class="space-y-1 border-l border-line">
                                @foreach ($page->headings as $heading)
                                    <li @class(['pl-3' => $heading->level === 2, 'pl-6' => $heading->level === 3])>
                                        <a
                                            href="#{{ $heading->anchor }}"
                                            class="block py-0.5 text-sm text-muted hover:text-ink"
                                        >
                                            {{ $heading->title }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </nav>
                    </div>
                </aside>
            @endif
        </div>
    </div>
</x-layouts.app>
