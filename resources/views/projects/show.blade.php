@extends('layouts.app')
@section('title', $project->title.' · Offcut')
@section('content')
    <a class="d-inline-block mb-4" href="{{ route('projects.index') }}">← Remade Gallery</a>
    <div class="row g-4 g-lg-5">
        <div class="col-lg-7">
            <div class="d-grid gap-3">
                @foreach ($project->photos as $photo)
                    <a href="{{ Storage::disk('public')->url($photo->path) }}">
                        <img class="w-100 rounded-3" src="{{ Storage::disk('public')->url($photo->path) }}"
                             alt="{{ $project->title }} · photo {{ $loop->iteration }}">
                    </a>
                @endforeach
            </div>
        </div>
        <div class="col-lg-5">
            <h1>{{ $project->title }}</h1>
            <p>
                <a href="{{ route('profiles.show', $project->author) }}">{{ $project->author->name }}</a>
                · {{ $project->author->faculty->name }} · {{ $project->created_at->format('j M Y') }}
            </p>
            <p style="white-space: pre-line">{{ $project->caption }}</p>
            @can('update', $project)
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a class="btn btn-primary" href="{{ route('projects.edit', $project) }}">Edit project</a>
                    <form method="post" action="{{ route('projects.destroy', $project) }}" onsubmit="return confirm('Delete this project and its photos?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger">Delete project</button>
                    </form>
                </div>
            @endcan
            @if ($project->items->isNotEmpty())
                <section class="mt-4">
                    <h2 class="h4">Reuse Chain</h2>
                    <h3 class="h6">Received items</h3>
                    <ul>
                        @foreach ($project->items as $item)
                            <li class="mb-2">
                                <a href="{{ route('items.show', $item) }}">{{ $item->title }}</a> · {{ $item->material->name }}
                                @if ($item->leftovers->isNotEmpty())
                                    <h4 class="h6 mt-2">Leftover items</h4>
                                    <ul>
                                        @foreach ($item->leftovers as $leftover)
                                            <li><a href="{{ route('items.show', $leftover) }}">{{ $leftover->title }}</a> · {{ $leftover->effectiveStatus()->name }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
@endsection
