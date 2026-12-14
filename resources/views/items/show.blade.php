@extends('layouts.app')
@section('title', $item->title.' · Offcut')
@section('content')
    <a href="{{ route('items.index') }}" class="d-inline-block mb-4">← Browse materials</a>
    <div class="row g-4 g-lg-5">
        <div class="col-lg-6">
            <div class="row g-2">
                @forelse ($item->photos as $photo)
                    <a href="{{ Storage::disk('public')->url($photo->path) }}" class="{{ $loop->first ? 'col-12' : 'col-3' }}">
                        <img class="w-100 rounded-3 object-fit-cover" style="aspect-ratio: 4 / 3"
                             alt="{{ $item->title }} · photo {{ $loop->iteration }}" src="{{ Storage::disk('public')->url($photo->path) }}">
                    </a>
                @empty
                    <div class="bg-body-tertiary d-grid align-items-center text-center rounded-4 display-6" style="aspect-ratio: 4 / 3">{{ $item->material->name }}</div>
                @endforelse
            </div>
        </div>
        <div class="col-lg-6">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="badge text-bg-light">{{ $item->effectiveStatus()->name }}</span>
                {{ $item->material->category->name }} / {{ $item->material->name }} · {{ $item->condition->label() }}
            </div>
            <h1>{{ $item->title }}</h1>
            <p>Offered by <a href="{{ route('profiles.show', $item->owner) }}">{{ $item->owner->name }}</a></p>
            <p style="white-space: pre-line">{{ $item->description }}</p>
            <dl class="row border-top pt-3">
                <dt class="col-5">Usable rectangle</dt><dd class="col-7">{{ $item->width }} × {{ $item->height }} cm</dd>
                <dt class="col-5">Thickness</dt><dd class="col-7">{{ $item->thickness }} mm</dd>
                <dt class="col-5">Quantity</dt><dd class="col-7">{{ $item->quantity }} {{ Str::plural('piece', $item->quantity) }} · take all</dd>
                @if ($item->reported_weight !== null)
                    <dt class="col-5">Owner-Reported Weight</dt>
                    <dd class="col-7">{{ number_format($item->reported_weight, round($item->reported_weight, 2) == $item->reported_weight ? 2 : 3) }} kg</dd>
                @else
                    <dt class="col-5">Estimated Weight</dt><dd class="col-7">{{ $item->estimated_weight }} kg</dd>
                @endif
                @if ($item->project_of_origin)
                    <dt class="col-5">Project of origin</dt><dd class="col-7">{{ $item->project_of_origin }}</dd>
                @endif
                <dt class="col-5">Pickup spot</dt><dd class="col-7">{{ $item->pickup_spot }}</dd>
                @if ($item->available_until)
                    <dt class="col-5">Available until</dt><dd class="col-7">{{ $item->available_until->format('j M Y') }}</dd>
                @endif
            </dl>
            @can('update', $item)
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <a class="btn btn-primary" href="{{ route('items.edit', $item) }}">{{ $item->effectiveStatus() === App\Enums\ItemStatus::Expired ? 'Republish item' : 'Edit item' }}</a>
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
