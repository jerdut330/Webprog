<div class="mb-3">
    <label class="form-label" for="password">{{ __('Password') }}</label>
    <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" autocomplete="new-password" minlength="8" required>
    <div class="form-text">{{ __('Use at least 8 characters.') }}</div>
    @error('password')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
<div class="mb-3">
    <label class="form-label" for="password_confirmation">{{ __('Confirm password') }}</label>
    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" autocomplete="new-password" minlength="8" required>
</div>
