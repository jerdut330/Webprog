@extends('layouts.app')
@section('title', 'Remade Gallery · Offcut')
@section('content')
    <header class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-4">
        <h1 class="mb-0">Remade Gallery</h1>
        @auth
            <a class="btn btn-primary" href="{{ route('projects.create') }}">Publish a Remade Post</a>
        @endauth
    </header>
    <form class="row g-3 align-items-end mb-4" action="{{ route('projects.index') }}" method="get">
        <label class="col-sm-6 col-lg-3">Material
            <select name="material_id" class="form-select">
                <option value="">All materials</option>
                @foreach ($materials as $material)
                    <option value="{{ $material->id }}" @selected(($filters['material_id'] ?? null) == $material->id)>{{ $material->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="col-sm-6 col-lg-3">Faculty
            <select name="faculty_id" class="form-select">
                <option value="">All faculties</option>
                @foreach ($faculties as $faculty)
                    <option value="{{ $faculty->id }}" @selected(($filters['faculty_id'] ?? null) == $faculty->id)>{{ $faculty->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="col-sm-6 col-lg-3">Sort
            <select name="sort" class="form-select">
                <option value="newest">Newest first</option>
                <option value="oldest" @selected(($filters['sort'] ?? null) === 'oldest')>Oldest first</option>
            </select>
        </label>
        <div class="col-sm-6 col-lg-3 d-flex gap-2">
            <button class="btn btn-primary">Apply filters</button>
            @if ($filters)
                <a class="btn btn-outline-secondary" href="{{ route('projects.index') }}">Reset</a>
            @endif
        </div>
    </form>
    <div style="column-width: 18rem; column-gap: 1.5rem">
        @forelse ($projects as $project)
            @php
                $cover = $project->photos->first();
                $materialsUsed = $project->items->pluck('material.name')->unique();
            @endphp
            <article class="card mb-4 overflow-hidden" style="break-inside: avoid">
                @if ($cover)
                    <a href="{{ route('projects.show', $project) }}" aria-label="{{ $project->title }}">
                        <img class="card-img-top" src="{{ Storage::disk('public')->url($cover->path) }}"
                             loading="lazy" alt="{{ $project->title }}">
                    </a>
                @endif
                <div class="card-body">
                    <h2 class="h5"><a href="{{ route('projects.show', $project) }}">{{ $project->title }}</a></h2>
                    <p class="mb-1"><a href="{{ route('profiles.show', $project->author) }}">{{ $project->author->name }}</a> · {{ $project->author->faculty->name }}</p>
                    <p class="small text-body-secondary mb-2">
                        <time datetime="{{ $project->created_at->toDateString() }}">{{ $project->created_at->format('j M Y') }}</time>
                    </p>
                    @if ($materialsUsed->isNotEmpty())
                        <p class="mb-0">{{ $materialsUsed->join(', ') }}</p>
                    @endif
                </div>
            </article>
        @empty
            <p class="text-body-secondary">No projects match these filters.</p>
        @endforelse
    </div>
    {{ $projects->links() }}
@endsection
