@extends('layouts.app')
@section('title', 'Find materials · Offcut')
@section('content')
    <header class="d-flex flex-wrap align-items-end gap-3 justify-content-between mb-4">
        <div>
            <h1 class="mb-2">Find materials</h1>
            <p class="text-body-secondary mb-0">Free leftovers from studios around campus. Enter the size you need and we’ll show what fits.</p>
        </div>
        <a href="{{ route('items.create') }}" class="btn btn-primary">Offer an item</a>
    </header>

    <div class="row g-4 align-items-start">
        <form method="get" action="{{ route('items.index') }}" class="col-lg-4 col-xl-3 sticky-lg-top vstack gap-3 oc-filters" aria-label="Filter materials">
            <fieldset class="oc-mat oc-finder">
                <legend>Size Finder</legend>
                <p>Enter any measurements you need. We check both orientations.</p>
                <div class="oc-finder-row mb-3">
                    <label>Minimum width (cm)
                        <span class="oc-measure">
                            <input type="number" name="width" min="0.01" step="0.01" value="{{ request('width') }}" class="form-control" inputmode="decimal">
                            <span class="oc-measure-unit" aria-hidden="true">cm</span>
                        </span>
                    </label>
                    <span class="oc-finder-times" aria-hidden="true">×</span>
                    <label>Minimum height (cm)
                        <span class="oc-measure">
                            <input type="number" name="height" min="0.01" step="0.01" value="{{ request('height') }}" class="form-control" inputmode="decimal">
                            <span class="oc-measure-unit" aria-hidden="true">cm</span>
                        </span>
                    </label>
                </div>
                <label class="mb-3">Exact thickness (mm)
                    <span class="oc-measure">
                        <input type="number" name="thickness" min="0.01" step="0.01" value="{{ request('thickness') }}" class="form-control" inputmode="decimal">
                        <span class="oc-measure-unit" aria-hidden="true">mm</span>
                    </span>
                </label>
                <button class="btn btn-outline-secondary w-100">Search sizes</button>
                <nav class="oc-material-key" aria-label="Browse by material family">
                    @foreach ($categories as $category)
                        <a href="{{ request()->fullUrlWithQuery(['category_id' => $category->id, 'page' => null]) }}"
                           data-material="{{ Str::slug($category->name) }}"
                           @if (request('category_id') == $category->id) aria-current="true" @endif><span class="oc-swatch" aria-hidden="true"></span>{{ $category->name }}</a>
                    @endforeach
                </nav>
            </fieldset>

            <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#more-filters"
                    aria-expanded="false" aria-controls="more-filters">More filters</button>
            <div class="oc-filter-panel vstack gap-3 collapse d-lg-flex" id="more-filters">
                <label>Search
                    <input class="form-control" type="search" name="q" maxlength="150" placeholder="Title or description" value="{{ request('q') }}">
                </label>
                <label>Category
                    <select class="form-select" name="category_id">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Material
                    <select class="form-select" name="material_id">
                        <option value="">All materials</option>
                        @foreach ($materials as $material)
                            <option value="{{ $material->id }}" @selected(request('material_id') == $material->id)>{{ $material->name }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="row g-2">
                    <label class="col-6">Condition
                        <select class="form-select" name="condition">
                            <option value="">Any</option>
                            @foreach (App\Enums\ItemCondition::cases() as $condition)
                                <option value="{{ $condition->value }}" @selected(request('condition') === $condition->value)>{{ $condition->label() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="col-6">Status
                        <select class="form-select" name="status">
                            @foreach (App\Enums\ItemStatus::cases() as $state)
                                <option value="{{ $state->value }}" @selected($state === $status)>{{ $state->name }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <label>Sort by
                    <select class="form-select" name="sort">
                        <option value="newest">Newest first</option>
                        <option value="ending_soon" @selected(request('sort') === 'ending_soon')>Ending soon</option>
                    </select>
                </label>
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-primary">Apply filters</button>
                    <a href="{{ route('items.index') }}" class="btn btn-link">Reset filters</a>
                </div>
            </div>
        </form>

        <section class="col-lg-8 col-xl-9" aria-labelledby="results-count">
            <div class="oc-results-head">
                <h2 id="results-count">{{ $items->total() }} {{ Str::plural('item', $items->total()) }}</h2>
                @if ($width || $height)
                    <span class="oc-active-size">At least {{ $width ? rtrim(rtrim(number_format($width, 2), '0'), '.') : 'any' }} × {{ $height ? rtrim(rtrim(number_format($height, 2), '0'), '.') : 'any' }} cm, either way round</span>
                @endif
            </div>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3 mb-4">
                @forelse ($items as $item)
                    <div class="col">@include('items.card', ['rotated' => $item->width < $width || $item->height < $height])</div>
                @empty
                    <div class="col-12 w-100">
                        <p class="offcut-empty">No matches yet. Try removing a filter or looking for a smaller cut.</p>
                    </div>
                @endforelse
            </div>
            {{ $items->links() }}
        </section>
    </div>
@endsection
