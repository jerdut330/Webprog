@extends('layouts.app')
@section('title', __('Dashboard').' · Offcut')
@section('content')
    <h1 class="mb-4">{{ __('Dashboard') }}</h1>

    {{-- Summary tiles --}}
    <div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
        <div class="col">
            <div class="oc-mat oc-points h-100 mb-0">
                <strong>{{ $points }} <span>{{ __('Eco Points') }}</span></strong>
            </div>
        </div>
        <div class="col">
            <div class="card card-body h-100 oc-dashboard-stat">
                <strong>{{ $incomingCounts['pending'] ?? 0 }}</strong>
                <span>{{ __('Requests waiting for you') }}</span>
            </div>
        </div>
        <div class="col">
            <div class="card card-body h-100 oc-dashboard-stat">
                <strong>{{ $items->count() }}</strong>
                <span>{{ __('Items offered') }}</span>
            </div>
        </div>
        <div class="col">
            <div class="card card-body h-100 oc-dashboard-stat">
                <strong>{{ $receivedItems->count() }}</strong>
                <span>{{ __('Items received') }}</span>
            </div>
        </div>
    </div>

    {{-- Requests: a status filter (links with ?incoming= or ?outgoing=) and cards of the same height --}}
    <div class="row g-4 mb-4 oc-dashboard">
        @include('exchange.request-list', ['key' => 'incoming', 'heading' => __('Incoming Requests'), 'requests' => $incoming, 'counts' => $incomingCounts, 'filter' => $incomingFilter])
        @include('exchange.request-list', ['key' => 'outgoing', 'heading' => __('My Requests'), 'requests' => $outgoing, 'counts' => $outgoingCounts, 'filter' => $outgoingFilter])
    </div>

    <div class="row g-4 oc-dashboard">
        <div class="col-lg-4">
            <section>
                <div class="d-flex align-items-center justify-content-between gap-3 mb-3 oc-dashboard-section-head">
                    <h2 class="mb-0">{{ __('My Items') }}</h2>
                    <a class="btn btn-primary btn-sm" href="{{ route('items.create') }}">{{ __('Offer an item') }}</a>
                </div>
                <div class="list-group">
                    @forelse ($items as $item)
                        <a class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-3"
                           href="{{ route('items.show', $item) }}">
                            <span class="text-break">{{ $item->title }}</span>
                            <span class="badge rounded-pill oc-status oc-status-{{ strtolower($item->effectiveStatus()->name) }}">{{ $item->effectiveStatus()->label() }}</span>
                        </a>
                    @empty
                        <p class="offcut-empty">{{ __('You haven’t offered any materials yet.') }}</p>
                    @endforelse
                </div>
            </section>
        </div>
        <div class="col-lg-4">
            @includeIf('reuse.dashboard')
        </div>
        <div class="col-lg-4">
            @if ($families->isNotEmpty())
                <section aria-labelledby="my-families">
                    <h2 id="my-families" class="mb-3">{{ __('My materials by family') }}</h2>
                    <ul class="list-group oc-families">
                        @foreach ($families as $row)
                            <li class="list-group-item d-flex align-items-center gap-2" data-material="{{ Str::slug($row['family']) }}">
                                <span class="oc-swatch" aria-hidden="true"></span>
                                <span class="me-auto">{{ $row['family'] }}
                                    <span class="d-block small text-body-secondary">{{ trans_choice(':count listing|:count listings', $row['count']) }}</span>
                                </span>
                                <strong class="text-nowrap"><x-kilograms :weight="$row['kg']" /></strong>
                            </li>
                        @endforeach
                    </ul>
                    <p class="small text-body-secondary mt-2 mb-0">
                        {{ __('Total listed') }}: <x-kilograms :weight="$families->sum('kg')" />
                    </p>
                </section>
            @endif
        </div>
    </div>
@endsection
