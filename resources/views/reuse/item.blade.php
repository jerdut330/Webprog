@if ($item->given_at || $item->source || $item->leftovers->isNotEmpty() || $item->remadePosts->isNotEmpty())
    <section class="border-top mt-5 pt-4 mb-4">
        <h2 class="h4">Reuse Chain</h2>
        @if ($item->source)
            <p>Leftover from <a href="{{ route('items.show', $item->source) }}">{{ $item->source->title }}</a></p>
        @endif
        @if ($item->status === App\Enums\ItemStatus::Given && $item->given_at && $item->receiver)
            <p>Handover to <a href="{{ route('profiles.show', $item->receiver) }}">{{ $item->receiver->name }}</a>
                on {{ $item->given_at->format('j M Y') }}</p>
        @endif
        @if ($item->remadePosts->isNotEmpty())
            <h3 class="h6">Remade projects</h3>
            <ul>
                @foreach ($item->remadePosts as $project)
                    <li><a href="{{ route('projects.show', $project) }}">{{ $project->title }}</a></li>
                @endforeach
            </ul>
        @endif
        @if ($item->leftovers->isNotEmpty())
            <h3 class="h6">Leftover items</h3>
            <ul>
                @foreach ($item->leftovers as $leftover)
                    <li><a href="{{ route('items.show', $leftover) }}">{{ $leftover->title }}</a> · {{ $leftover->effectiveStatus()->name }}</li>
                @endforeach
            </ul>
        @endif
        @can('giveAwayLeftovers', $item)
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-primary" href="{{ route('items.leftovers.create', $item) }}">Give Away Leftovers</a>
                <a class="btn btn-outline-primary" href="{{ route('projects.create') }}">Publish a Remade Post</a>
            </div>
        @endcan
    </section>
@endif
