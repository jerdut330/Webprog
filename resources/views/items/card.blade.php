<article class="card h-100 overflow-hidden">
    @if ($photo = $item->photos->first())
        <img src="{{ Storage::disk('public')->url($photo->path) }}" alt="{{ $item->title }}"
             class="card-img-top object-fit-cover" style="aspect-ratio: 4 / 3" loading="lazy">
    @else
        <div class="bg-body-tertiary d-grid align-items-center text-center fs-4" style="aspect-ratio: 4 / 3">{{ $item->material->name }}</div>
    @endif
    <div class="card-body">
        <div class="d-flex gap-2 flex-wrap small mb-2">
            <span class="badge text-bg-light">{{ $item->material->name }}</span>
            <span>{{ $item->condition->label() }}</span>
            <span class="ms-auto">{{ $item->effectiveStatus()->name }}</span>
        </div>
        <h3 class="h5"><a class="stretched-link text-reset text-decoration-none" href="{{ route('items.show', $item) }}">{{ $item->title }}</a></h3>
        <p class="mb-0">{{ $item->width }} × {{ $item->height }} cm · {{ $item->thickness }} mm · {{ $item->quantity }} {{ Str::plural('piece', $item->quantity) }}</p>
        @if ($item->available_until)
            <p class="small text-body-secondary mb-0 mt-1">Available until {{ $item->available_until->format('j M Y') }}</p>
        @endif
        @if ($rotated ?? false)
            <span class="badge text-bg-warning mt-2">Fits when rotated</span>
        @endif
    </div>
</article>
