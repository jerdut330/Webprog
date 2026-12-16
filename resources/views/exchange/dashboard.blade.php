@extends('layouts.app')
@section('title', 'Dashboard · Offcut')
@section('content')
    <h1 class="mb-4">Dashboard</h1>
    <div class="row g-4 align-items-start oc-dashboard">
        <div class="col-lg-8">
            @foreach (['Incoming Requests' => $incoming, 'My Requests' => $outgoing] as $heading => $requests)
                <section class="mb-5">
                    <h2 class="mb-3">{{ $heading }}</h2>
                    @forelse ($requests as $exchange)
                        <article class="card card-body oc-panel oc-request">
                            @if ($exchange->item->hidden_at)
                                <h3 class="h5 text-break">{{ $exchange->item->title }}</h3>
                                <p class="mb-2">Hidden by moderation</p>
                            @else
                                <h3 class="h5 mb-2"><a class="text-reset" href="{{ route('items.show', $exchange->item) }}">{{ $exchange->item->title }}</a></h3>
                            @endif
                            @include('exchange.request', ['item' => $exchange->item])
                        </article>
                    @empty
                        <p class="offcut-empty">No requests yet.</p>
                    @endforelse
                </section>
            @endforeach
            @includeIf('reuse.dashboard')
        </div>

        <aside class="col-lg-4 sticky-lg-top oc-dashboard-aside">
            <div class="oc-mat oc-points">
                <strong>{{ $points }} <span>Eco Points</span></strong>
            </div>
            <section>
                <div class="d-flex align-items-center justify-content-between gap-3 mb-3 oc-dashboard-section-head">
                    <h2 class="mb-0">My Items</h2>
                    <a class="btn btn-primary btn-sm" href="{{ route('items.create') }}">Offer an item</a>
                </div>
                <div class="list-group">
                    @forelse ($items as $item)
                        <a class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-3"
                           href="{{ route('items.show', $item) }}">
                            <span class="text-break">{{ $item->title }}</span>
                            <span class="badge rounded-pill oc-status oc-status-{{ strtolower($item->effectiveStatus()->name) }}">{{ $item->effectiveStatus()->name }}</span>
                        </a>
                    @empty
                        <p class="offcut-empty">You haven’t offered any materials yet.</p>
                    @endforelse
                </div>
            </section>
        </aside>
    </div>
@endsection
