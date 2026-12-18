@auth
    <details class="border-top mt-4 pt-3" @if ($errors->itemReport->any()) open @endif>
        <summary class="fw-semibold">{{ __('Report item') }}</summary>
        <form method="post" action="{{ route('items.reports.store', $item) }}" class="mt-3">
            @csrf
            <div class="mb-3">
                <label for="item-report-reason" class="form-label">{{ __('Reason') }}</label>
                <select class="form-select @error('reason', 'itemReport') is-invalid @enderror"
                        id="item-report-reason" name="reason" required>
                    <option value="">{{ __('Select a reason') }}</option>
                    @foreach (App\Enums\ItemReportReason::cases() as $reason)
                        <option value="{{ $reason->value }}" @selected($errors->itemReport->any() && old('reason') === $reason->value)>
                            {{ $reason->label() }}
                        </option>
                    @endforeach
                </select>
                @error('reason', 'itemReport')
                    <p class="invalid-feedback mb-0">{{ $message }}</p>
                @enderror
            </div>
            <div class="mb-3">
                <label for="item-report-description" class="form-label">{{ __('Description') }} <span class="text-body-secondary">{{ __('(optional)') }}</span></label>
                <textarea class="form-control @error('description', 'itemReport') is-invalid @enderror"
                          id="item-report-description" name="description" rows="3" maxlength="1000">{{ $errors->itemReport->any() ? old('description') : '' }}</textarea>
                @error('description', 'itemReport')
                    <p class="invalid-feedback mb-0">{{ $message }}</p>
                @enderror
            </div>
            <button class="btn btn-outline-secondary">{{ __('Submit Item Report') }}</button>
        </form>
    </details>
@endauth
