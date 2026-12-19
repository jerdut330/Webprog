@extends('layouts.app')
@section('title', $project->exists ? __('Edit Remade Post').' · Offcut' : __('Publish a Remade Post').' · Offcut')
@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-lg-10 col-xl-8">
            <div class="card border-0 shadow rounded-4 oc-form-card">
                <div class="card-body p-4 p-md-5">
                    <h1 class="text-center">{{ $project->exists ? __('Edit Remade Post') : __('Publish a Remade Post') }}</h1>
                    @if (! $project->exists && $received->isEmpty())
                        <p>{{ __('You can publish a project after receiving an item through a verified handover.') }}</p>
                        <a href="{{ route('dashboard') }}">{{ __('Return to your dashboard') }}</a>
                    @else
                        <form class="card card-body p-lg-4" method="post" action="{{ $project->exists ? route('projects.update', $project) : route('projects.store') }}" enctype="multipart/form-data">
                            @csrf
                            @if ($project->exists)
                                @method('PUT')
                            @else
                                <input type="hidden" name="submission_key" value="{{ old('submission_key', $submissionKey) }}">
                            @endif
                            <label class="mb-3">{{ __('Title') }}
                                <input class="form-control @error('title') is-invalid @enderror" name="title" required maxlength="150" value="{{ old('title', $project->title) }}">
                                @error('title')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </label>
                            <label class="mb-3">{{ __('Caption') }}
                                <textarea class="form-control @error('caption') is-invalid @enderror" name="caption" rows="5" required minlength="10" maxlength="1000">{{ old('caption', $project->caption) }}</textarea>
                                @error('caption')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </label>
                            <label class="mb-3">{{ __('Project photos') }}
                                <input @class(['form-control', 'is-invalid' => $errors->has('photos') || $errors->has('photos.*')]) type="file" name="photos[]" @required(! $project->exists)
                                       multiple accept="image/jpeg,image/png,image/webp">
                                <span class="form-text">{{ __('Choose one to five JPG, PNG or WebP images, each up to 2 MB. The first is your cover.') }}</span>
                                @if ($errors->has('photos') || $errors->has('photos.*'))
                                    <div class="invalid-feedback">{{ $errors->first('photos') ?: $errors->first('photos.*') }}</div>
                                @endif
                            </label>
                            @if ($project->exists)
                                <div class="mb-3 d-flex flex-wrap gap-2">
                                    @foreach ($project->photos as $photo)
                                        <img width="64" height="64" class="rounded object-fit-cover"
                                             alt="{{ __('Current photo :number', ['number' => $loop->iteration]) }}" src="{{ Storage::disk('public')->url($photo->path) }}">
                                    @endforeach
                                </div>
                                <p class="form-text">{{ __('Choose new photos to replace the current set.') }}</p>
                                @if ($project->items->isNotEmpty())
                                    <h2 class="h5 mt-3">{{ __('Linked items') }}</h2>
                                    <ul>
                                        @foreach ($project->items as $item)
                                            <li>{{ $item->title }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            @else
                                <fieldset class="mb-4">
                                    <legend class="h5">{{ __('Items you used') }}</legend>
                                    <p id="project-source-help" class="text-body-secondary">{{ __('Choose at least one received item. These links stay fixed after publication.') }}</p>
                                    @foreach ($received as $item)
                                        <label class="form-check">
                                            <input class="form-check-input" type="checkbox" name="item_ids[]" value="{{ $item->id }}"
                                                   aria-describedby="project-source-help" @checked(in_array($item->id, (array) old('item_ids', [])))>
                                            <span class="form-check-label">{{ $item->title }}</span>
                                        </label>
                                    @endforeach
                                    @if ($errors->has('item_ids') || $errors->has('item_ids.*'))
                                        <div class="text-danger small">{{ $errors->first('item_ids') ?: $errors->first('item_ids.*') }}</div>
                                    @endif
                                </fieldset>
                            @endif
                            <div><button class="btn btn-primary">{{ $project->exists ? __('Save changes') : __('Publish project') }}</button></div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
