@props(['photos', 'title', 'id'])
{{-- Bootstrap carousel: one big photo at a time, with arrows and dots when there is more than one. --}}
<div id="{{ $id }}" class="carousel slide oc-photos" data-bs-ride="false">
    @if ($photos->count() > 1)
        <div class="carousel-indicators">
            @foreach ($photos as $photo)
                <button type="button" data-bs-target="#{{ $id }}" data-bs-slide-to="{{ $loop->index }}" @class(['active' => $loop->first])
                        @if ($loop->first) aria-current="true" @endif aria-label="{{ __('Photo :number', ['number' => $loop->iteration]) }}"></button>
            @endforeach
        </div>
    @endif
    <div class="carousel-inner rounded-4">
        @foreach ($photos as $photo)
            <div @class(['carousel-item', 'active' => $loop->first])>
                <img src="{{ Storage::disk('public')->url($photo->path) }}" class="d-block w-100" alt="{{ $title }} · {{ __('photo :number', ['number' => $loop->iteration]) }}">
            </div>
        @endforeach
    </div>
    @if ($photos->count() > 1)
        <button class="carousel-control-prev" type="button" data-bs-target="#{{ $id }}" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">{{ __('Previous photo') }}</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#{{ $id }}" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">{{ __('Next photo') }}</span>
        </button>
    @endif
</div>
