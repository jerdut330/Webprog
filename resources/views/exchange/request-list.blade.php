{{-- One column of the Dashboard: Incoming Requests or My Requests.
     The filter buttons are plain links (?incoming=pending); DashboardController does the filtering. --}}
<section class="col-lg-6" id="{{ $key }}">
    <h2 class="mb-3">{{ $heading }}</h2>
    <ul class="nav nav-pills gap-1 mb-3 oc-request-filter">
        @foreach (['' => __('All'), 'pending' => __('Pending'), 'accepted' => __('Accepted'), 'completed' => __('Completed'), 'rejected' => __('Rejected')] as $status => $label)
            <li class="nav-item">
                <a @class(['nav-link', 'active' => $filter == $status])
                   @if ($filter == $status) aria-current="page" @endif
                   href="{{ route('dashboard', array_merge(request()->query(), [$key => $status ?: null])) }}#{{ $key }}">
                    {{ $label }}
                    <span class="badge rounded-pill text-bg-light ms-1">{{ $status ? ($counts[$status] ?? 0) : $counts->sum() }}</span>
                </a>
            </li>
        @endforeach
    </ul>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-1 row-cols-xxl-2 g-3">
        @forelse ($requests as $exchange)
            <div class="col">
                <article class="card h-100 oc-panel oc-request">
                    <div class="card-body d-flex flex-column">
                        @if ($exchange->item->hidden_at)
                            <h3 class="h5 text-break">{{ $exchange->item->title }}</h3>
                            <p class="mb-2">{{ __('Hidden by moderation') }}</p>
                        @else
                            <h3 class="h5 mb-2"><a class="text-reset" href="{{ route('items.show', $exchange->item) }}">{{ $exchange->item->title }}</a></h3>
                        @endif
                        @include('exchange.request', ['item' => $exchange->item])
                    </div>
                </article>
            </div>
        @empty
            <div class="col-12">
                <p class="offcut-empty mb-0">{{ $filter ? __('No requests in this status.') : __('No requests yet.') }}</p>
            </div>
        @endforelse
    </div>
</section>
