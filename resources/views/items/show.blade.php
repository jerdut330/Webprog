@extends('layouts.app')
@section('title', $item->title.' · Offcut')
@section('content')
    @php($itemStatus = $item->effectiveStatus())
    <a href="{{ route('items.index') }}" class="d-inline-block mb-4">← Browse materials</a>
    <div class="row g-4 g-lg-5 oc-item">
        <div class="col-lg-6">
            <div class="oc-gallery">
                @forelse ($item->photos as $photo)
                    <a href="{{ Storage::disk('public')->url($photo->path) }}">
                        <img alt="{{ $item->title }} · photo {{ $loop->iteration }}" src="{{ Storage::disk('public')->url($photo->path) }}">
                    </a>
                @empty
                    <div class="oc-card-placeholder bg-body-tertiary rounded-4" style="grid-column: 1 / -1; aspect-ratio: 4 / 3">{{ $item->material->name }}</div>
                @endforelse
            </div>

            <figure class="oc-mat oc-drawing" data-material="{{ Str::slug($item->material->category->name) }}" aria-label="Usable rectangle drawn to scale: {{ $item->width }} by {{ $item->height }} cm">
                <div class="oc-drawing-frame">
                    <div class="oc-piece" style="--w: {{ (float) $item->width }}; --h: {{ (float) $item->height }}">
                        <span class="oc-dim oc-dim-w" aria-hidden="true"><span>{{ $item->width }} cm</span></span>
                        <span class="oc-dim oc-dim-h" aria-hidden="true"><span>{{ $item->height }} cm</span></span>
                    </div>
                </div>
                <figcaption class="oc-drawing-note">Usable rectangle, drawn to scale</figcaption>
            </figure>
        </div>

        <div class="col-lg-6">
            <div class="oc-item-kicker">
                <span class="badge rounded-pill oc-status oc-status-{{ strtolower($itemStatus->name) }}">{{ $itemStatus->name }}</span>
                <span>{{ $item->material->category->name }} / {{ $item->material->name }} · {{ $item->condition->label() }}</span>
            </div>
            <h1>{{ $item->title }}</h1>
            <p class="oc-owner">Offered by <a href="{{ route('profiles.show', $item->owner) }}">{{ $item->owner->name }}</a></p>
            <p style="white-space: pre-line">{{ $item->description }}</p>

            <dl class="oc-facts">
                <div><dt>Usable rectangle</dt><dd>{{ $item->width }} × {{ $item->height }} cm</dd></div>
                <div><dt>Thickness</dt><dd>{{ $item->thickness }} mm</dd></div>
                <div><dt>Quantity</dt><dd>{{ $item->quantity }} {{ Str::plural('piece', $item->quantity) }} · take all</dd></div>
                @if ($item->reported_weight !== null)
                    <div><dt>Owner-Reported Weight</dt>
                    <dd>{{ number_format($item->reported_weight, round($item->reported_weight, 2) == $item->reported_weight ? 2 : 3) }} kg</dd></div>
                @else
                    <div><dt>Estimated Weight</dt><dd>{{ $item->estimated_weight }} kg</dd></div>
                @endif
                <div><dt>Pickup spot</dt><dd>{{ $item->pickup_spot }}</dd></div>
                @if ($item->available_until)
                    <div><dt>Available until</dt><dd>{{ $item->available_until->format('j M Y') }}</dd></div>
                @endif
                @if ($item->project_of_origin)
                    <div style="grid-column: 1 / -1"><dt>Project of origin</dt><dd>{{ $item->project_of_origin }}</dd></div>
                @endif
            </dl>

            @can('update', $item)
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <a class="btn btn-primary" href="{{ route('items.edit', $item) }}">{{ $itemStatus === App\Enums\ItemStatus::Expired ? 'Republish item' : 'Edit item' }}</a>
                    <form method="post" action="{{ route('items.destroy', $item) }}" onsubmit="return confirm('Delete this item and its photos?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger">Delete item</button>
                    </form>
                </div>
            @endcan
            @includeIf('exchange.item')
            @includeIf('admin.report')
        </div>
    </div>
    @includeIf('reuse.item')
@endsection
