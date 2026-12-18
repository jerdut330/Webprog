@extends('layouts.app')

@section('title', 'Offcut — '.__('campus material exchange'))

@section('content')
    <section class="row g-4 g-lg-5 align-items-center home-hero">
        <div class="col-md-6 home-hero-copy">
            <p class="offcut-eyebrow">{{ config('offcut.campus', 'BINUS University Alam Sutera') }}</p>
            <h1>{{ __('Make more with leftovers.') }}</h1>
            <p class="home-hero-description">{{ __('Find free studio materials for your next project, or pass on the pieces you have left. Pick up right here on campus.') }}</p>
            <div class="home-hero-actions">
                <a class="btn btn-primary btn-lg" href="{{ route('items.index') }}">{{ __('Browse materials') }}</a>
                <a class="btn btn-outline-primary btn-lg" href="{{ route('items.create') }}">{{ __('Offer an item') }}</a>
            </div>
        </div>
        <div class="col-md-6">
            <figure class="home-hero-figure" aria-hidden="true">
                <div class="home-hero-photo"></div>
            </figure>
        </div>
    </section>

    <section class="card card-body impact-panel impact-panel-campus oc-mat" aria-labelledby="campus-impact">
        <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-4 impact-panel-heading">
            <h2 id="campus-impact" class="offcut-section-title">{{ __('Campus impact') }}</h2>
            <a class="offcut-text-link" href="{{ route('leaderboard.index') }}">{{ __('View leaderboard') }}</a>
        </div>
        <dl class="row row-cols-3 g-3 g-sm-4 mb-0 impact-stats">
            <x-impact-stat label="{{ __('Materials Saved') }}"><x-kilograms :weight="$impact['materials_saved']" /></x-impact-stat>
            <x-impact-stat label="{{ __('Verified Handovers') }}">{{ number_format($impact['handovers']) }}</x-impact-stat>
            <x-impact-stat label="{{ __('Remade projects') }}">{{ number_format($impact['projects']) }}</x-impact-stat>
        </dl>
    </section>

    <section class="home-listings" aria-labelledby="recent-items">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4 offcut-section-heading">
            <div>
                <h2 id="recent-items">{{ __('Fresh from the studio') }}</h2>
                <p>{{ __('Recently listed items available for campus pickup.') }}</p>
            </div>
            <a class="offcut-text-link" href="{{ route('items.index') }}">{{ __('Browse all items') }}</a>
        </div>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
            @forelse ($items as $item)
                <div class="col">@include('items.card')</div>
            @empty
                <div class="col-12">
                    <p class="offcut-empty">{{ __('There are no available Items yet.') }} <a href="{{ route('items.create') }}">{{ __('Offer the first one') }}</a>.</p>
                </div>
            @endforelse
        </div>
    </section>
    @if ($project && Route::has('projects.index'))
        <section class="card overflow-hidden home-project" aria-labelledby="featured-project">
            <div class="row g-0 align-items-center">
                @if ($photo = $project->photos->first())
                    <a class="col-md-6 home-project-photo" href="{{ route('projects.show', $project) }}" aria-label="{{ $project->title }}">
                        <img src="{{ Storage::disk('public')->url($photo->path) }}" alt="" loading="lazy">
                    </a>
                @endif
                <div class="col-md home-project-copy">
                    <p class="offcut-eyebrow">{{ __('Made from Offcut materials') }}</p>
                    <h2 id="featured-project">{{ $project->title }}</h2>
                    <p>{{ Str::limit($project->caption, 160) }}</p>
                    <a class="offcut-text-link" href="{{ route('projects.index') }}">{{ __('Explore the Remade Gallery') }}</a>
                </div>
            </div>
        </section>
    @endif
@endsection
