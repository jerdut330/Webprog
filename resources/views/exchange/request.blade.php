@if ($item->hidden_at)
    <span class="badge rounded-pill oc-status oc-status-{{ strtolower($exchange->status->name) }} mb-2">{{ $exchange->status->label() }}</span>
@else
    <div class="oc-request-head">
        <a href="{{ route('profiles.show', $exchange->requester) }}">{{ $exchange->requester->name }}</a>
        <span class="badge rounded-pill oc-status oc-status-{{ strtolower($exchange->status->name) }}">{{ $exchange->status->label() }}</span>
    </div>
    <p class="oc-message text-break">{{ $exchange->message }}</p>
    @if ($exchange->cancellation_reason)
        <p class="small text-body-secondary">
            {{ __('Cancellation reason') }} · {{ __(\App\Models\ItemRequest::CANCELLATION_REASONS[$exchange->cancellation_reason]) }}
        </p>
    @endif
@endif
<div class="d-flex flex-wrap gap-2 mt-auto">
    @can('withdraw', $exchange)
        <form method="post" action="{{ route('requests.withdraw', $exchange) }}">
            @csrf
            <button class="btn btn-sm btn-outline-secondary">{{ __('Withdraw request') }}</button>
        </form>
    @endcan
    @can('accept', $exchange)
        <form method="post" action="{{ route('requests.accept', $exchange) }}">
            @csrf
            <button class="btn btn-sm btn-primary">{{ __('Accept request') }}</button>
        </form>
    @endcan
    @can('reject', $exchange)
        <form method="post" action="{{ route('requests.reject', $exchange) }}">
            @csrf
            <button class="btn btn-sm btn-outline-secondary">{{ __('Reject') }}</button>
        </form>
    @endcan
</div>
@if ($exchange->status === \App\Enums\RequestStatus::Accepted)
    <section class="oc-handover">
        @unless ($item->hidden_at)
            <p class="oc-handover-title mb-0">{{ __('Awaiting Handover') }}</p>
            <p class="mb-0 text-body-secondary">{{ __('Pickup at :spot', ['spot' => $item->pickup_spot]) }}</p>
        @endunless
        @can('viewPickup', $exchange)
            <div class="oc-pin"><span>{{ __('Pickup PIN') }}</span> <strong>{{ $exchange->pickup_pin }}</strong></div>
            <p class="small text-body-secondary">{{ __('Share this code with the owner only after taking the item.') }}</p>
            <a class="btn btn-success" rel="noreferrer" target="_blank"
               href="https://wa.me/{{ $item->owner->whatsapp }}?text={{ rawurlencode(__('Hi! When can I pick up :title at :spot?', ['title' => $item->title, 'spot' => $item->pickup_spot])) }}">
                WhatsApp +{{ $item->owner->whatsapp }}
            </a>
        @endcan
        @can('verify', $exchange)
            <form method="post" action="{{ route('requests.verify', $exchange) }}" class="d-flex flex-wrap align-items-end gap-2 mt-3">
                @csrf
                <label class="form-label mb-0">
                    {{ __('Pickup PIN from requester') }}
                    <input class="form-control mt-1 fs-5 fw-bold" style="letter-spacing: .3em; max-width: 9rem" type="text" name="pickup_pin" inputmode="numeric" autocomplete="off"
                           pattern="[0-9]{4}" minlength="4" maxlength="4" required>
                </label>
                <button class="btn btn-primary">{{ __('Confirm handover') }}</button>
            </form>
        @endcan
        @can('remind', $exchange)
            @if ($exchange->reminderOnCooldown())
                <p class="small text-body-secondary mt-3 mb-0">{{ __('Another reminder can be sent 24 hours after the last one.') }}</p>
            @else
                <form method="post" action="{{ route('requests.remind', $exchange) }}" class="mt-3">
                    @csrf
                    <button class="btn btn-outline-secondary btn-sm">{{ __('Send handover reminder') }}</button>
                </form>
            @endif
        @endcan
        @can('cancel', $exchange)
            <details class="mt-3 border-top pt-2">
                <summary>{{ __('Cancel reservation') }}</summary>
                <form method="post" action="{{ route('requests.cancel', $exchange) }}" class="mt-3">
                    @csrf
                    <label class="d-block">
                        {{ __('Private reason') }}
                        <select class="form-select mt-1" name="reason" required>
                            <option value="">{{ __('Select a reason') }}</option>
                            @foreach (\App\Models\ItemRequest::CANCELLATION_REASONS as $value => $label)
                                <option value="{{ $value }}">{{ __($label) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="btn btn-sm btn-danger mt-2">{{ __('Confirm cancellation') }}</button>
                </form>
            </details>
        @endcan
    </section>
@endif
