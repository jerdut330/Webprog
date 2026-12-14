<div class="d-flex justify-content-between align-items-center gap-3">
    <a href="{{ route('profiles.show', $exchange->requester) }}">{{ $exchange->requester->name }}</a>
    <span class="badge text-bg-light">{{ $exchange->status->name }}</span>
</div>
<p class="text-break">{{ $exchange->message }}</p>
<div class="d-flex flex-wrap gap-2">
    @can('withdraw', $exchange)
        <form method="post" action="{{ route('requests.withdraw', $exchange) }}">
            @csrf
            <button class="btn btn-sm btn-outline-secondary">Withdraw request</button>
        </form>
    @endcan
    @can('reject', $exchange)
        <form method="post" action="{{ route('requests.reject', $exchange) }}">
            @csrf
            <button class="btn btn-sm btn-outline-secondary">Reject</button>
        </form>
    @endcan
</div>
