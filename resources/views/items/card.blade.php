@php($itemStatus = $item->effectiveStatus())
<article class="card h-100 oc-card" data-material="{{ Str::slug($item->material->category->name) }}">
    <div class="oc-card-photo">
        @if ($photo = $item->photos->first())
            <img class="card-img-top" src="{{ Storage::disk('public')->url($photo->path) }}" alt="{{ $item->title }}" loading="lazy">
        @else
            <div class="oc-card-placeholder">{{ $item->material->name }}</div>
        @endif
        <span class="badge rounded-pill oc-status oc-status-{{ strtolower($itemStatus->name) }}">{{ $itemStatus->label() }}</span>
    </div>
    <div class="card-body oc-card-body">
        <h3 class="card-title oc-card-title"><a class="stretched-link" href="{{ route('items.show', $item) }}">{{ $item->title }}</a></h3>
        <p class="oc-spec">
            <span class="oc-glyph" aria-hidden="true"><span style="--w: {{ (float) $item->width }}; --h: {{ (float) $item->height }}"></span></span>
            <span>
                <span class="oc-spec-size">{{ $item->width }} × {{ $item->height }} cm</span>
                <span class="oc-spec-extra">{{ __(':thickness mm thick', ['thickness' => $item->thickness]) }} · {{ trans_choice(':count piece|:count pieces', $item->quantity) }}</span>
            </span>
        </p>
        @if ($rotated ?? false)
            <span class="oc-fit">{{ __('Fits when rotated') }}</span>
        @endif
        <div class="oc-card-meta">
            <span class="oc-material"><span class="oc-swatch" aria-hidden="true"></span>{{ $item->material->name }}</span>
            <span>{{ $item->condition->label() }}</span>
            @if ($item->available_until)
                <span class="ms-auto">{{ __('Until :date', ['date' => $item->available_until->translatedFormat('j M')]) }}</span>
            @endif
        </div>
    </div>
</article>
