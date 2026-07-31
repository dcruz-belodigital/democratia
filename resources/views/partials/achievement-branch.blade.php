{{--
    One tile and, recursively, everything that depends on it.

    A partial rather than a component so the recursion is plain: `$achievement`, its
    tile, then a child list built from the registry's dependents. Retired achievements
    are already absent from `dependents()`, so a path does not break when one is
    withdrawn — the tiles behind it simply attach to what is left.
--}}
@php
    $entry = $progress->get($achievement->key);
    $dependents = $registry->dependents($achievement->key);
@endphp

@if ($entry)
    <x-achievement-tile :entry="$entry" />

    @if ($dependents->isNotEmpty())
        <ul>
            @foreach ($dependents as $dependent)
                <li>
                    @include('partials.achievement-branch', ['achievement' => $dependent])
                </li>
            @endforeach
        </ul>
    @endif
@endif
