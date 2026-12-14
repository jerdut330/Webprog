@extends('layouts.app')
@section('title', 'Dashboard · Offcut')
@section('content')
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
        <h1 class="mb-0">Dashboard</h1>
        <span class="badge rounded-pill text-bg-success fs-6">{{ $points }} Eco Points</span>
    </div>
    <section class="mb-5">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h2 class="h4 mb-0">My Items</h2>
            <a class="btn btn-primary btn-sm" href="{{ route('items.create') }}">Offer an item</a>
        </div>
        <div class="list-group">
            @forelse ($items as $item)
                <a class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-3"
                   href="{{ route('items.show', $item) }}">
                    <span class="text-break">{{ $item->title }}</span>
                    <span class="badge text-bg-light">{{ $item->effectiveStatus()->name }}</span>
                </a>
            @empty
                <p class="text-body-secondary">You haven’t offered any materials yet.</p>
            @endforelse
        </div>
    </section>
    @foreach (['Incoming Requests' => $incoming, 'My Requests' => $outgoing] as $heading => $requests)
        <section class="mb-5">
            <h2 class="h4 mb-3">{{ $heading }}</h2>
            @forelse ($requests as $exchange)
                <article class="border rounded-3 p-3 mb-3">
                    @if ($exchange->item->hidden_at)
                        <h3 class="h5 text-break">{{ $exchange->item->title }}</h3>
                        <p class="mb-2">Hidden by moderation</p>
                    @else
                        <h3 class="h5"><a href="{{ route('items.show', $exchange->item) }}">{{ $exchange->item->title }}</a></h3>
                    @endif
                    @include('exchange.request', ['item' => $exchange->item])
                </article>
            @empty
                <p class="text-body-secondary">No requests yet.</p>
            @endforelse
        </section>
    @endforeach
    @includeIf('reuse.dashboard')
@endsection
