@extends('layouts.app')
@section('title', 'Publish a Remade Post · Offcut')
@section('content')
    <div class="mx-auto" style="max-width: 48rem">
        <h1>Publish a Remade Post</h1>
        @if ($received->isEmpty())
            <p>You can publish a project after receiving an item through a verified handover.</p>
            <a href="{{ route('dashboard') }}">Return to your dashboard</a>
        @else
            <form class="card card-body p-lg-4" method="post" action="{{ route('projects.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="submission_key" value="{{ old('submission_key', $submissionKey) }}">
                <label class="mb-3">Title
                    <input class="form-control" name="title" required maxlength="150" value="{{ old('title') }}">
                </label>
                <label class="mb-3">Caption
                    <textarea class="form-control" name="caption" rows="5" required minlength="10" maxlength="1000">{{ old('caption') }}</textarea>
                </label>
                <label class="mb-3">Project photos
                    <input class="form-control" type="file" name="photos[]" required multiple accept="image/jpeg,image/png,image/webp">
                    <span class="form-text">Choose one to five JPG, PNG or WebP images, each up to 2 MB. The first is your cover.</span>
                </label>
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
                <div><button class="btn btn-primary">Publish project</button></div>
            </form>
        @endif
    </div>
@endsection
