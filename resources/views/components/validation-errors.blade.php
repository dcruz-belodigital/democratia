@if ($errors->any())
    <x-alert variant="danger" :title="__('app.validation_summary.title')" class="mb-6">
        <ul class="list-inside list-disc space-y-1">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </x-alert>
@endif
