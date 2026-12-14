@extends('layouts.app')
@section('title', 'Find materials · Offcut')
@section('content')
    <header class="d-flex flex-wrap align-items-center gap-3 justify-content-between mb-4">
        <h1 class="mb-0">Find materials</h1>
        <a href="{{ route('items.create') }}" class="btn btn-primary">Offer an item</a>
    </header>
    <form method="get" action="{{ route('items.index') }}" class="card card-body p-lg-4 mb-4">
        <div class="row g-3">
            <label class="col-sm-8">Search
                <input class="form-control" type="search" name="q" maxlength="150" placeholder="Search titles and descriptions" value="{{ request('q') }}">
            </label>
            <label class="col-sm-4">Sort by
                <select class="form-select" name="sort">
                    <option value="newest">Newest first</option>
                    <option value="ending_soon" @selected(request('sort') === 'ending_soon')>Ending soon</option>
                </select>
            </label>
            <label class="col-6 col-lg-3">Category
                <select class="form-select" name="category_id">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="col-6 col-lg-3">Material
                <select class="form-select" name="material_id">
                    <option value="">All materials</option>
                    @foreach ($materials as $material)
                        <option value="{{ $material->id }}" @selected(request('material_id') == $material->id)>{{ $material->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="col-6 col-lg-3">Condition
                <select class="form-select" name="condition">
                    <option value="">Any condition</option>
                    @foreach (App\Enums\ItemCondition::cases() as $condition)
                        <option value="{{ $condition->value }}" @selected(request('condition') === $condition->value)>{{ $condition->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="col-6 col-lg-3">Status
                <select class="form-select" name="status">
                    @foreach (App\Enums\ItemStatus::cases() as $state)
                        <option value="{{ $state->value }}" @selected($state === $status)>{{ $state->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <fieldset class="mt-4 border-top pt-3">
            <legend class="h5">Size Finder</legend>
            <p class="small text-body-secondary">Enter any measurements you need. We check both orientations.</p>
            <div class="row g-3">
                @foreach (['width' => 'Minimum width (cm)', 'height' => 'Minimum height (cm)', 'thickness' => 'Exact thickness (mm)'] as $field => $label)
                    <label class="col-md-4">{{ $label }}
                        <input type="number" name="{{ $field }}" min="0.01" step="0.01" value="{{ request($field) }}" class="form-control">
                    </label>
                @endforeach
            </div>
        </fieldset>
        <div class="d-flex gap-2 mt-3">
            <button class="btn btn-primary px-4">Search</button>
            <a href="{{ route('items.index') }}" class="btn btn-link">Reset filters</a>
        </div>
    </form>
    <h2 class="h5 mb-3">{{ $items->total() }} {{ Str::plural('item', $items->total()) }}</h2>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4 mb-4">
        @forelse ($items as $item)
            <div class="col">@include('items.card', ['rotated' => $item->width < $width || $item->height < $height])</div>
        @empty
            <p class="col-12 w-100">No matches yet. Try removing a filter or looking for a smaller cut.</p>
        @endforelse
    </div>
    {{ $items->links() }}
@endsection
