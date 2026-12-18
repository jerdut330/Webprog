@extends('layouts.app')
@section('title', __('Remade Gallery').' · Offcut')
@section('content')
    <header class="oc-gallery-head">
        <div>
            <h1 class="mb-2">{{ __('Remade Gallery') }}</h1>
            <p class="text-body-secondary mb-0">{{ __('Models, prototypes and studio work built from materials passed on through Offcut.') }}</p>
        </div>
        @auth
            <a class="btn btn-primary" href="{{ route('projects.create') }}">{{ __('Publish a Remade Post') }}</a>
        @endauth
    </header>

    <form class="oc-gallery-filters" action="{{ route('projects.index') }}" method="get" aria-label="{{ __('Filter projects') }}">
        <label>{{ __('Material') }}
            <select name="material_id" class="form-select">
                <option value="">{{ __('All materials') }}</option>
                @foreach ($materials as $material)
                    <option value="{{ $material->id }}" @selected(($filters['material_id'] ?? null) == $material->id)>{{ $material->name }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('Faculty') }}
            <select name="faculty_id" class="form-select">
                <option value="">{{ __('All faculties') }}</option>
                @foreach ($faculties as $faculty)
                    <option value="{{ $faculty->id }}" @selected(($filters['faculty_id'] ?? null) == $faculty->id)>{{ $faculty->name }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('Sort') }}
            <select name="sort" class="form-select">
                <option value="newest">{{ __('Newest first') }}</option>
                <option value="oldest" @selected(($filters['sort'] ?? null) === 'oldest')>{{ __('Oldest first') }}</option>
            </select>
        </label>
        <div class="d-flex gap-2">
            <button class="btn btn-primary">{{ __('Apply filters') }}</button>
            @if ($filters)
                <a class="btn btn-outline-secondary" href="{{ route('projects.index') }}">{{ __('Reset') }}</a>
            @endif
        </div>
    </form>

    @php
        $featured = (! $filters && $projects->onFirstPage()) ? $projects->first() : null;
    @endphp

    @if ($featured)
        @php
            $cover = $featured->photos->first();
        @endphp
        <article class="oc-remade-feature">
            @if ($cover)
                <a class="oc-remade-feature-photo" href="{{ route('projects.show', $featured) }}" tabindex="-1" aria-hidden="true">
                    <img src="{{ Storage::disk('public')->url($cover->path) }}" alt="">
                </a>
            @endif
            <div class="oc-remade-feature-copy">
                <p class="oc-remade-latest">{{ __('Latest project') }}</p>
                <h2><a class="text-reset text-decoration-none" href="{{ route('projects.show', $featured) }}">{{ $featured->title }}</a></h2>
                <p class="oc-remade-byline">
                    <a href="{{ route('profiles.show', $featured->author) }}">{{ $featured->author->name }}</a>,
                    {{ $featured->author->faculty->name }}
                    <time class="d-block" datetime="{{ $featured->created_at->toDateString() }}">{{ $featured->created_at->translatedFormat('j M Y') }}</time>
                </p>
                <p class="oc-remade-caption">{{ Str::limit($featured->caption, 220) }}</p>
                @if ($featured->items->isNotEmpty())
                    <div class="oc-made-from">
                        <span class="oc-made-from-label">{{ __('Made from') }}</span>
                        <ul>
                            @foreach ($featured->items as $used)
                                <li><span class="oc-material">{{ $used->material->name }}</span> {{ $used->title }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <a class="btn btn-primary align-self-start" href="{{ route('projects.show', $featured) }}">{{ __('See the project') }}</a>
            </div>
        </article>
    @endif

    @php
        $rest = $featured ? $projects->getCollection()->slice(1) : $projects->getCollection();
    @endphp

    @if ($rest->isNotEmpty())
        @if ($featured)
            <h2 class="oc-gallery-more">{{ __('More projects') }}</h2>
        @endif
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xxl-4 g-3 mb-4">
            @foreach ($rest as $project)
                @php
                    $cover = $project->photos->first();
                    $materialsUsed = $project->items->pluck('material.name')->unique();
                @endphp
                <div class="col">
                    <article class="card h-100 oc-card">
                        <div class="oc-card-photo">
                            @if ($cover)
                                <img src="{{ Storage::disk('public')->url($cover->path) }}" loading="lazy" alt="{{ $project->title }}">
                            @else
                                <div class="oc-card-placeholder">{{ $project->title }}</div>
                            @endif
                        </div>
                        <div class="card-body oc-card-body">
                            <h3 class="card-title oc-card-title"><a class="stretched-link" href="{{ route('projects.show', $project) }}">{{ $project->title }}</a></h3>
                            <p class="mb-0 text-body-secondary small">
                                {{ $project->author->name }}, {{ $project->author->faculty->name }}
                            </p>
                            <div class="oc-card-meta">
                                @if ($materialsUsed->isNotEmpty())
                                    <span class="oc-material">{{ $materialsUsed->join(', ') }}</span>
                                @endif
                                <time class="ms-auto" datetime="{{ $project->created_at->toDateString() }}">{{ $project->created_at->translatedFormat('j M Y') }}</time>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    @elseif (! $featured)
        <p class="offcut-empty">{{ __('No projects match these filters.') }} <a href="{{ route('projects.index') }}">{{ __('Show all projects') }}</a>.</p>
    @endif

    @if ($featured && $rest->isEmpty())
        <section class="oc-remade-invite">
            <h2>{{ __('Made something with Offcut materials?') }}</h2>
            <p>{{ __('Once a handover is verified, post what you built and link the pieces you used. It shows up here and on each item’s reuse chain.') }}</p>
            @auth
                <a class="btn btn-outline-primary" href="{{ route('projects.create') }}">{{ __('Publish a Remade Post') }}</a>
            @else
                <a class="btn btn-outline-primary" href="{{ route('items.index') }}">{{ __('Find materials') }}</a>
            @endauth
        </section>
    @endif

    {{ $projects->links() }}
@endsection
