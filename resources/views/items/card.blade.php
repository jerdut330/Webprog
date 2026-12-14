@php($itemStatus = $item->effectiveStatus())
<article class="oc-card" data-material="{{ Str::slug($item->material->category->name) }}">
    <div class="oc-card-photo">
        @if ($photo = $item->photos->first())
            <img src="{{ Storage::disk('public')->url($photo->path) }}" alt="{{ $item->title }}" loading="lazy">
        @else
            <div class="oc-card-placeholder">{{ $item->material->name }}</div>
        @endif
        <span class="oc-status oc-status-{{ strtolower($itemStatus->name) }}">{{ $itemStatus->name }}</span>
    </div>
    <div class="oc-card-body">
        <h3 class="oc-card-title"><a class="stretched-link" href="{{ route('items.show', $item) }}">{{ $item->title }}</a></h3>
        <p class="oc-spec">
            <span class="oc-glyph" aria-hidden="true"><span style="--w: {{ (float) $item->width }}; --h: {{ (float) $item->height }}"></span></span>
            <span>
                <span class="oc-spec-size">{{ $item->width }} × {{ $item->height }} cm</span>
                <span class="oc-spec-extra">{{ $item->thickness }} mm thick · {{ $item->quantity }} {{ Str::plural('piece', $item->quantity) }}</span>
            </span>
        </p>
        @if ($rotated ?? false)
            <span class="oc-fit">Fits when rotated</span>
        @endif
        <div class="oc-card-meta">
            <span class="oc-material"><span class="oc-swatch" aria-hidden="true"></span>{{ $item->material->name }}</span>
            <span>{{ $item->condition->label() }}</span>
            @if ($item->available_until)
                <span class="ms-auto">Until {{ $item->available_until->format('j M') }}</span>
            @endif
        </div>
    </div>
</article>
