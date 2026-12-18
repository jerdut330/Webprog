@extends('layouts.app')
@section('title', $project->title.' · Offcut')
@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-4">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('Home') }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route('projects.index') }}">{{ __('Remade Gallery') }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $project->title }}</li>
        </ol>
    </nav>
    <div class="row g-4 g-lg-5 oc-item">
        <div class="col-lg-6">
            <x-photo-carousel :photos="$project->photos" :title="$project->title" id="project-photos" />
        </div>
        <div class="col-lg-6">
            @php
                $usedMaterials = $project->items->pluck('material.name')->unique();
                $reusedKg = $project->items->sum(fn ($used) => $used->reported_weight ?? $used->estimated_weight);
            @endphp
            <h1>{{ $project->title }}</h1>
            <p style="white-space: pre-line" class="oc-remade-caption">{{ $project->caption }}</p>

            <dl class="oc-facts">
                <div><dt>{{ __('Made from') }}</dt><dd>{{ trans_choice(':count Offcut item|:count Offcut items', $project->items->count()) }}</dd></div>
                <div><dt>{{ __('Material reused') }}</dt><dd><x-kilograms :weight="$reusedKg" /></dd></div>
                <div><dt>{{ __('Materials') }}</dt><dd>{{ $usedMaterials->isNotEmpty() ? $usedMaterials->join(', ') : __('Not listed') }}</dd></div>
                <div><dt>{{ __('Published') }}</dt><dd>{{ $project->created_at->translatedFormat('j M Y') }}</dd></div>
            </dl>

            <a class="oc-author-card" href="{{ route('profiles.show', $project->author) }}">
                @if ($project->author->avatar)
                    <img src="{{ Storage::disk('public')->url($project->author->avatar) }}" class="profile-avatar object-fit-cover" alt="">
                @else
                    <span class="profile-avatar" aria-hidden="true">{{ Str::upper(Str::substr($project->author->name, 0, 1)) }}</span>
                @endif
                <span>
                    <strong>{{ $project->author->name }}</strong>
                    <small>{{ $project->author->major ? $project->author->major.', ' : '' }}{{ $project->author->faculty->name }}</small>
                    <span class="oc-author-more">{{ __('See their profile and listings') }}</span>
                </span>
            </a>

            @if ($project->items->isNotEmpty())
                <div class="card mt-4">
                    <div class="card-header fw-semibold">{{ __('Made from these Offcut items') }}</div>
                    <div class="list-group list-group-flush">
                        @foreach ($project->items as $item)
                            @php($thumb = $item->photos->first())
                            <a class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3" href="{{ route('items.show', $item) }}">
                                @if ($thumb)
                                    <img src="{{ Storage::disk('public')->url($thumb->path) }}" class="rounded-3 object-fit-cover flex-shrink-0" width="64" height="64" alt="">
                                @endif
                                <span>
                                    <strong class="d-block">{{ $item->title }}</strong>
                                    <small class="text-body-secondary">{{ $item->material->name }} · {{ $item->width }} × {{ $item->height }} cm · {{ __('from :name', ['name' => $item->owner->name]) }}</small>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="card bg-body-tertiary border-0 mt-4">
                <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <p class="mb-0">{{ __('Have leftovers from your own build? Pass them on.') }}</p>
                    <a class="btn btn-outline-primary" href="{{ route('items.create') }}">{{ __('Offer an item') }}</a>
                </div>
            </div>

            @can('update', $project)
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a class="btn btn-primary" href="{{ route('projects.edit', $project) }}">{{ __('Edit project') }}</a>
                    <form method="post" action="{{ route('projects.destroy', $project) }}" onsubmit="return confirm({{ Js::from(__('Delete this project and its photos?')) }})">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger">{{ __('Delete project') }}</button>
                    </form>
                </div>
            @endcan
        </div>
    </div>

    @if ($project->items->isNotEmpty())
        <section class="oc-chain-section" aria-labelledby="reuse-chain">
            <h2 id="reuse-chain">{{ __('Reuse Chain') }}</h2>
            <p class="text-body-secondary">{{ __('Where the materials came from, what was made, and what was passed on afterwards.') }}</p>
            <div class="oc-mat oc-chain">
                <div class="oc-chain-step">
                    <h3>{{ __('Received items') }}</h3>
                    @foreach ($project->items as $item)
                        @php($thumb = $item->photos->first())
                        <a class="oc-chain-card" href="{{ route('items.show', $item) }}">
                            @if ($thumb)
                                <img src="{{ Storage::disk('public')->url($thumb->path) }}" alt="">
                            @endif
                            <span>
                                <strong>{{ $item->title }}</strong>
                                <small>{{ $item->material->name }}, {{ __('from :name', ['name' => $item->owner->name]) }}</small>
                            </span>
                        </a>
                    @endforeach
                </div>
                <span class="oc-chain-arrow" aria-hidden="true"></span>
                <div class="oc-chain-step">
                    <h3>{{ __('Made into') }}</h3>
                    <div class="oc-chain-card oc-chain-card-current" aria-current="page">
                        @if ($cover = $project->photos->first())
                            <img src="{{ Storage::disk('public')->url($cover->path) }}" alt="">
                        @endif
                        <span>
                            <strong>{{ $project->title }}</strong>
                            <small>{{ __('This project') }}</small>
                        </span>
                    </div>
                </div>
                @php($leftovers = $project->items->flatMap->leftovers)
                <span class="oc-chain-arrow" aria-hidden="true"></span>
                <div class="oc-chain-step">
                    <h3>{{ __('Leftover items') }}</h3>
                    @forelse ($leftovers as $leftover)
                        @php($thumb = $leftover->photos->first())
                        <a class="oc-chain-card" href="{{ route('items.show', $leftover) }}">
                            @if ($thumb)
                                <img src="{{ Storage::disk('public')->url($thumb->path) }}" alt="">
                            @endif
                            <span>
                                <strong>{{ $leftover->title }}</strong>
                                <small><span class="badge rounded-pill oc-status oc-status-{{ strtolower($leftover->effectiveStatus()->name) }}">{{ $leftover->effectiveStatus()->label() }}</span></small>
                            </span>
                        </a>
                    @empty
                        <p class="oc-chain-empty">{{ __('No leftovers passed on yet.') }}</p>
                    @endforelse
                </div>
            </div>
        </section>
    @endif
@endsection
