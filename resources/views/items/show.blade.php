@extends('layouts.app')
@section('title', $item->title.' · Offcut')
@section('content')
    @php($itemStatus = $item->effectiveStatus())
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-4">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('Home') }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route('items.index') }}">{{ __('Browse') }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $item->title }}</li>
        </ol>
    </nav>
    <div class="row g-4 g-lg-5 oc-item">
        <div class="col-lg-6">
            @if ($item->photos->isNotEmpty())
                <x-photo-carousel :photos="$item->photos" :title="$item->title" id="item-photos" />
            @else
                <div class="oc-card-placeholder bg-body-tertiary rounded-4" style="aspect-ratio: 4 / 3">{{ $item->material->name }}</div>
            @endif

            <figure class="oc-mat oc-drawing" data-material="{{ Str::slug($item->material->category->name) }}" aria-label="{{ __('Usable rectangle drawn to scale: :width by :height cm', ['width' => $item->width, 'height' => $item->height]) }}">
                <div class="oc-drawing-frame">
                    <div class="oc-piece" style="--w: {{ (float) $item->width }}; --h: {{ (float) $item->height }}">
                        <span class="oc-dim oc-dim-w" aria-hidden="true"><span>{{ $item->width }} cm</span></span>
                        <span class="oc-dim oc-dim-h" aria-hidden="true"><span>{{ $item->height }} cm</span></span>
                    </div>
                </div>
                <figcaption class="oc-drawing-note">{{ __('Usable rectangle, drawn to scale') }}</figcaption>
            </figure>
        </div>

        <div class="col-lg-6">
            <div class="oc-item-kicker">
                <span class="badge rounded-pill oc-status oc-status-{{ strtolower($itemStatus->name) }}">{{ $itemStatus->label() }}</span>
                <span>{{ $item->material->category->name }} / {{ $item->material->name }} · {{ $item->condition->label() }}</span>
            </div>
            <h1>{{ $item->title }}</h1>
            <p class="oc-owner">{{ __('Offered by') }} <a href="{{ route('profiles.show', $item->owner) }}">{{ $item->owner->name }}</a></p>
            <p style="white-space: pre-line">{{ $item->description }}</p>

            <dl class="oc-facts">
                <div><dt>{{ __('Usable rectangle') }}</dt><dd>{{ $item->width }} × {{ $item->height }} cm</dd></div>
                <div><dt>{{ __('Thickness') }}</dt><dd>{{ $item->thickness }} mm</dd></div>
                <div><dt>{{ __('Quantity') }}</dt><dd>{{ trans_choice(':count piece|:count pieces', $item->quantity) }} · {{ __('take all') }}</dd></div>
                @if ($item->reported_weight !== null)
                    <div><dt>{{ __('Owner-Reported Weight') }}</dt>
                    <dd>{{ number_format($item->reported_weight, round($item->reported_weight, 2) == $item->reported_weight ? 2 : 3) }} kg</dd></div>
                @else
                    <div><dt>{{ __('Estimated Weight') }}</dt><dd>{{ $item->estimated_weight }} kg</dd></div>
                @endif
                <div><dt>{{ __('Pickup spot') }}</dt><dd>{{ $item->pickup_spot }}</dd></div>
                @if ($item->available_until)
                    <div><dt>{{ __('Available until') }}</dt><dd>{{ $item->available_until->translatedFormat('j M Y') }}</dd></div>
                @endif
                @if ($item->project_of_origin)
                    <div style="grid-column: 1 / -1"><dt>{{ __('Project of origin') }}</dt><dd>{{ $item->project_of_origin }}</dd></div>
                @endif
            </dl>

            @can('update', $item)
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <a class="btn btn-primary" href="{{ route('items.edit', $item) }}">{{ $itemStatus === App\Enums\ItemStatus::Expired ? __('Republish item') : __('Edit item') }}</a>
                    <form method="post" action="{{ route('items.destroy', $item) }}" onsubmit="return confirm({{ Js::from(__('Delete this item and its photos?')) }})">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger">{{ __('Delete item') }}</button>
                    </form>
                </div>
            @endcan
            @includeIf('exchange.item')

            <a class="oc-author-card mt-4" href="{{ route('profiles.show', $item->owner) }}">
                @if ($item->owner->avatar)
                    <img src="{{ Storage::disk('public')->url($item->owner->avatar) }}" class="profile-avatar object-fit-cover" alt="">
                @else
                    <span class="profile-avatar" aria-hidden="true">{{ Str::upper(Str::substr($item->owner->name, 0, 1)) }}</span>
                @endif
                <span>
                    <strong>{{ $item->owner->name }}</strong>
                    <small>{{ $item->owner->major ? $item->owner->major.', ' : '' }}{{ $item->owner->faculty->name }}</small>
                    <span class="oc-author-more">{{ __('See their profile and listings') }}</span>
                </span>
            </a>

            <div class="card mt-4">
                <div class="card-header fw-semibold">{{ __('How pickup works') }}</div>
                <ol class="list-group list-group-flush list-group-numbered">
                    <li class="list-group-item">{{ __('Request the item and say what you will make with it.') }}</li>
                    <li class="list-group-item">{{ __('If the owner accepts, you get a Pickup PIN.') }}</li>
                    <li class="list-group-item">{{ __('Meet at the pickup spot and give the owner your PIN. Both of you earn Eco Points.') }}</li>
                </ol>
            </div>

            @includeIf('admin.report')
        </div>
    </div>
    @includeIf('reuse.item')
@endsection
