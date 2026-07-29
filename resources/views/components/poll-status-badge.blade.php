@props(['status'])

@inject('presenter', App\Support\PollCardPresenter::class)

<x-badge :variant="$presenter->statusVariant($status)" :title="$status->description()">
    {{ $status->label() }}
</x-badge>
