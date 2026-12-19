@extends('admin.layout')
@section('title', ($category->exists ? 'Edit Category' : 'Add Category').' · Offcut')
@section('adminContent')
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6 col-xl-5">
            <div class="card border-0 shadow rounded-4 oc-form-card">
                <div class="card-body p-4 p-md-5">
                    <h1 class="text-center">{{ $category->exists ? __('Edit Category') : __('Add Category') }}</h1>
                    <form method="post" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
                        @csrf
                        @if ($category->exists)
                            @method('PUT')
                        @endif
                        <div class="mb-3">
                            <label for="category-name" class="form-label">{{ __('Name') }}</label>
                            <input class="form-control @error('name') is-invalid @enderror" id="category-name" name="name"
                                   value="{{ old('name', $category->name) }}" maxlength="255" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button class="btn btn-primary">{{ $category->exists ? __('Save changes') : __('Add Category') }}</button>
                        <a class="btn btn-outline-secondary" href="{{ route('admin.categories.index') }}">{{ __('Cancel') }}</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
