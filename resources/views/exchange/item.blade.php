@auth
    @php
        $active = $item->requests()->active()->with('requester')
            ->when(auth()->id() !== $item->owner_id, fn ($query) => $query->where('requester_id', auth()->id()))
            ->get();
    @endphp
    @foreach ($active as $exchange)
        <div class="card card-body oc-panel oc-request mb-3">
            @include('exchange.request')
        </div>
    @endforeach
    @can('request', $item)
        <form method="post" action="{{ route('requests.store', $item) }}" class="card card-body oc-panel">
            @csrf
            <label for="message" class="form-label fw-semibold">{{ __('What will you make with this item?') }}</label>
            <textarea id="message" name="message" class="form-control @error('message') is-invalid @enderror" rows="3" minlength="10" maxlength="500" required>{{ old('message') }}</textarea>
            @error('message')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text mb-3">{{ __('Request the entire bundle. Write 10–500 characters for the owner.') }}</div>
            <button class="btn btn-primary btn-lg">{{ __('Request this item') }}</button>
        </form>
    @endcan
@else
    @if ($item->effectiveStatus() === \App\Enums\ItemStatus::Available)
        <a class="btn btn-primary btn-lg" href="{{ route('login') }}">{{ __('Sign in to request') }}</a>
    @endif
@endauth
