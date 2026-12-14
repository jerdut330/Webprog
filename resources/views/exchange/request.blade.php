<div class="d-flex justify-content-between align-items-center gap-3">
    <a href="{{ route('profiles.show', $exchange->requester) }}">{{ $exchange->requester->name }}</a>
    <span class="badge text-bg-light">{{ $exchange->status->name }}</span>
</div>
<p class="text-break">{{ $exchange->message }}</p>
