@extends('layouts.app')
@section('title', $project->exists ? 'Edit Remade Post · Offcut' : 'Publish a Remade Post · Offcut')
@section('content')
    <div class="mx-auto" style="max-width: 48rem">
        <h1>{{ $project->exists ? 'Edit Remade Post' : 'Publish a Remade Post' }}</h1>
        @if (! $project->exists && $received->isEmpty())
            <p>You can publish a project after receiving an item through a verified handover.</p>
            <a href="{{ route('dashboard') }}">Return to your dashboard</a>
        @else
            <form class="card card-body p-lg-4" method="post" action="{{ $project->exists ? route('projects.update', $project) : route('projects.store') }}" enctype="multipart/form-data">
                @csrf
                @if ($project->exists)
                    @method('PUT')
                @else
                    <input type="hidden" name="submission_key" value="{{ old('submission_key', $submissionKey) }}">
                @endif
                <label class="mb-3">Title
                    <input class="form-control" name="title" required maxlength="150" value="{{ old('title', $project->title) }}">
                </label>
                <label class="mb-3">Caption
                    <textarea class="form-control" name="caption" rows="5" required minlength="10" maxlength="1000">{{ old('caption', $project->caption) }}</textarea>
                </label>
                <label class="mb-3">Project photos
                    <input class="form-control" type="file" name="photos[]" @required(! $project->exists)
                           multiple accept="image/jpeg,image/png,image/webp">
                    <span class="form-text">Choose one to five JPG, PNG or WebP images, each up to 2 MB. The first is your cover.</span>
                </label>
                @if ($project->exists)
                    <div class="mb-3 d-flex flex-wrap gap-2">
                        @foreach ($project->photos as $photo)
                            <img width="64" height="64" class="rounded object-fit-cover"
                                 alt="Current photo {{ $loop->iteration }}" src="{{ Storage::disk('public')->url($photo->path) }}">
                        @endforeach
                    </div>
                    <p class="form-text">Choose new photos to replace the current set.</p>
                    @if ($project->items->isNotEmpty())
                        <h2 class="h5 mt-3">Linked items</h2>
                        <ul>
                            @foreach ($project->items as $item)
                                <li>{{ $item->title }}</li>
                            @endforeach
                        </ul>
                    @endif
                @else
                    <fieldset class="mb-4">
                        <legend class="h5">Items you used</legend>
                        <p id="project-source-help" class="text-body-secondary">Choose at least one received item. These links stay fixed after publication.</p>
                        @foreach ($received as $item)
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="item_ids[]" value="{{ $item->id }}"
                                       aria-describedby="project-source-help" @checked(in_array($item->id, (array) old('item_ids', [])))>
                                <span class="form-check-label">{{ $item->title }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                @endif
                <div><button class="btn btn-primary">{{ $project->exists ? 'Save changes' : 'Publish project' }}</button></div>
            </form>
        @endif
    </div>
@endsection
