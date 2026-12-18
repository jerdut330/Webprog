<section class="mb-5">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <h2 class="h4 mb-0">{{ __('My Remade Posts') }}</h2>
        @if ($receivedItems->isNotEmpty())
            <a class="btn btn-primary btn-sm" href="{{ route('projects.create') }}">{{ __('Publish a Remade Post') }}</a>
        @endif
    </div>
    <div class="list-group">
        @forelse ($remadeProjects as $project)
            <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                <a class="text-break" href="{{ route('projects.show', $project) }}">{{ $project->title }}</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('projects.edit', $project) }}">{{ __('Edit project') }}</a>
            </div>
        @empty
            <p class="text-body-secondary">{{ __('You have no published projects.') }}</p>
        @endforelse
    </div>
</section>
<section class="mb-5">
    <h2 class="h4 mb-3">{{ __('Received Items') }}</h2>
    <div class="list-group">
        @forelse ($receivedItems as $item)
            <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                <a class="text-break" href="{{ route('items.show', $item) }}">{{ $item->title }}</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('items.leftovers.create', $item) }}">{{ __('Give Away Leftovers') }}</a>
            </div>
        @empty
            <p class="text-body-secondary">{{ __('Your verified receipts will appear here.') }}</p>
        @endforelse
    </div>
</section>
