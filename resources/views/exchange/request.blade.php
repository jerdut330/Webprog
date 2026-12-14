@if ($item->hidden_at)
    <span class="badge text-bg-light mb-2">{{ $exchange->status->name }}</span>
@else
    <div class="d-flex justify-content-between align-items-center gap-3">
        <a href="{{ route('profiles.show', $exchange->requester) }}">{{ $exchange->requester->name }}</a>
        <span class="badge text-bg-light">{{ $exchange->status->name }}</span>
    </div>
    <p class="text-break">{{ $exchange->message }}</p>
    @if ($exchange->cancellation_reason)
        <p class="small text-body-secondary">
            Cancellation reason · {{ \App\Models\ItemRequest::CANCELLATION_REASONS[$exchange->cancellation_reason] }}
        </p>
    @endif
@endif
<div class="d-flex flex-wrap gap-2">
    @can('withdraw', $exchange)
        <form method="post" action="{{ route('requests.withdraw', $exchange) }}">
            @csrf
            <button class="btn btn-sm btn-outline-secondary">Withdraw request</button>
        </form>
    @endcan
    @can('accept', $exchange)
        <form method="post" action="{{ route('requests.accept', $exchange) }}">
            @csrf
            <button class="btn btn-sm btn-primary">Accept request</button>
        </form>
    @endcan
    @can('reject', $exchange)
        <form method="post" action="{{ route('requests.reject', $exchange) }}">
            @csrf
            <button class="btn btn-sm btn-outline-secondary">Reject</button>
        </form>
    @endcan
</div>
@if ($exchange->status === \App\Enums\RequestStatus::Accepted)
    <section class="bg-body-tertiary rounded-3 p-3">
        @unless ($item->hidden_at)
            <h4 class="h6 fw-bold">Awaiting Handover</h4>
            <p>{{ $item->pickup_spot }}</p>
        @endunless
        @can('viewPickup', $exchange)
            <div><span>Pickup PIN</span> <strong class="fs-4 font-monospace">{{ $exchange->pickup_pin }}</strong></div>
            <p class="small">Share this code with the owner only after taking the item.</p>
            <a class="btn btn-success btn-sm" rel="noreferrer" target="_blank"
               href="https://wa.me/{{ $item->owner->whatsapp }}?text={{ rawurlencode('Hi! When can I pick up '.$item->title.' at '.$item->pickup_spot.'?') }}">
                WhatsApp +{{ $item->owner->whatsapp }}
            </a>
        @endcan
        @can('verify', $exchange)
            <form method="post" action="{{ route('requests.verify', $exchange) }}" class="d-flex align-items-end gap-2 mt-3">
                @csrf
                <label class="form-label mb-0">
                    Pickup PIN from requester
                    <input class="form-control mt-1" type="text" name="pickup_pin" inputmode="numeric" autocomplete="off"
                           pattern="[0-9]{4}" minlength="4" maxlength="4" required>
                </label>
                <button class="btn btn-primary">Confirm handover</button>
            </form>
        @endcan
        @can('remind', $exchange)
            @if ($exchange->reminderOnCooldown())
                <p class="small text-body-secondary mt-3 mb-0">Another reminder can be sent 24 hours after the last one.</p>
            @else
                <form method="post" action="{{ route('requests.remind', $exchange) }}" class="mt-3">
                    @csrf
                    <button class="btn btn-outline-secondary btn-sm">Send handover reminder</button>
                </form>
            @endif
        @endcan
        @can('cancel', $exchange)
            <details class="mt-3 border-top pt-2">
                <summary>Cancel reservation</summary>
                <form method="post" action="{{ route('requests.cancel', $exchange) }}" class="mt-3">
                    @csrf
                    <label class="d-block">
                        Private reason
                        <select class="form-select mt-1" name="reason" required>
                            <option value="">Select a reason</option>
                            @foreach (\App\Models\ItemRequest::CANCELLATION_REASONS as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="btn btn-sm btn-danger mt-2">Confirm cancellation</button>
                </form>
            </details>
        @endcan
    </section>
@endif
