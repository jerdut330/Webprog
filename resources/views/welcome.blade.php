@extends('layouts.app')

@section('title', 'Offcut — campus material exchange')

@section('content')
    <section class="home-hero">
        <div class="home-hero-copy">
            <p class="offcut-eyebrow">{{ config('offcut.campus', 'BINUS University Alam Sutera') }}</p>
            <h1>Make more with <em>leftovers.</em></h1>
            <p class="home-hero-description">Find free studio materials for your next project, or pass on the pieces you have left. Pick up right here on campus.</p>
            <div class="home-hero-actions">
                <a class="btn btn-primary" href="{{ route('items.index') }}">Browse materials <span aria-hidden="true">↗</span></a>
                <a class="btn btn-outline-primary" href="{{ route('items.create') }}">Offer an Item</a>
            </div>
        </div>
        <div class="home-hero-photo" aria-hidden="true"></div>
    </section>

    <section class="impact-panel impact-panel-campus" aria-labelledby="campus-impact">
        <div class="impact-panel-heading">
            <h2 id="campus-impact" class="offcut-section-title">Campus impact</h2>
            <a class="offcut-text-link" href="{{ route('leaderboard.index') }}">View Leaderboard <span aria-hidden="true">↗</span></a>
        </div>
        <dl class="impact-stats">
            <x-impact-stat label="Materials Saved"><x-kilograms :weight="$impact['materials_saved']" /></x-impact-stat>
            <x-impact-stat label="Verified Handovers">{{ number_format($impact['handovers']) }}</x-impact-stat>
            <x-impact-stat label="Remade projects">{{ number_format($impact['projects']) }}</x-impact-stat>
        </dl>
    </section>

    <section class="home-listings" aria-labelledby="recent-items">
        <div class="offcut-section-heading">
            <div>
                <h2 id="recent-items">Fresh from the studio</h2>
                <p>Recently listed Items available for campus pickup.</p>
            </div>
            <a class="offcut-text-link" href="{{ route('items.index') }}">Browse all Items <span aria-hidden="true">↗</span></a>
        </div>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
            @forelse ($items as $item)
                <div class="col">@include('items.card')</div>
            @empty
                <div class="col-12">
                    <p class="offcut-empty">There are no available Items yet. <a href="{{ route('items.create') }}">Offer the first one</a>.</p>
                </div>
            @endforelse
        </div>
    </section>
    @if ($project && Route::has('projects.index'))
        <section class="home-project" aria-labelledby="featured-project">
            @if ($photo = $project->photos->first())
                <a class="home-project-photo" href="{{ route('projects.show', $project) }}" aria-label="{{ $project->title }}">
                    <img src="{{ Storage::disk('public')->url($photo->path) }}" alt="" loading="lazy">
                </a>
            @endif
            <div class="home-project-copy">
                <p class="offcut-eyebrow">Remade Gallery</p>
                <h2 id="featured-project">{{ $project->title }}</h2>
                <p>{{ Str::limit($project->caption, 160) }}</p>
                <a class="offcut-text-link" href="{{ route('projects.index') }}">Explore the Remade Gallery <span aria-hidden="true">↗</span></a>
            </div>
        </section>
    @endif
@endsection
