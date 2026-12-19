@extends('layouts.app')
@section('title', $source ? __('Give Away Leftovers').' · Offcut' : ($item->exists ? __('Edit item').' · Offcut' : __('Offer an item').' · Offcut'))
@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-10 col-xl-8">
        <div class="card border-0 shadow rounded-4 oc-form-card">
            <div class="card-body p-4 p-md-5">
                <h1 class="text-center">{{ $source ? __('Give Away Leftovers') : ($item->exists ? __('Edit item') : __('Offer an item')) }}</h1>
                @if ($source)
                    <p>{{ __('From') }} <a href="{{ route('items.show', $source) }}">{{ $source->title }}</a>{{ __('. Enter the measurements and condition of the pieces you have left.') }}</p>
                @endif
                @if ($item->effectiveStatus() === App\Enums\ItemStatus::Expired)
                    <p class="alert alert-info">{{ __('Choose a new available until date to republish this item.') }}</p>
                @endif
                <p class="text-body-secondary">{{ __('One pickup for the whole bundle. List different sizes or materials separately.') }}</p>
                @unless (auth()->user()->whatsapp)
                    <p class="alert alert-warning"><a href="{{ route('profile.edit') }}">{{ __('Add your WhatsApp number') }}</a> {{ __('before publishing. Only your selected requester can see it during a reservation.') }}</p>
                @endunless
                <form method="post" action="{{ $source ? route('items.leftovers.store', $source) : ($item->exists ? route('items.update', $item) : route('items.store')) }}" enctype="multipart/form-data">
                    @csrf
                    @if ($item->exists)
                        @method('PUT')
                    @endif
                    <div class="row g-3">
                        <label class="col-12">{{ __('Title') }}
                            <input name="title" required maxlength="150" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $item->title) }}">
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </label>
                        <label class="col-sm-6">{{ __('Material') }}
                            <select name="material_id" class="form-select @error('material_id') is-invalid @enderror" required>
                                @unless ($item->source_item_id)
                                    <option value="">{{ __('Choose material') }}</option>
                                @endunless
                                @foreach ($materials as $material)
                                    <option value="{{ $material->id }}" data-density="{{ $material->density }}" data-category="{{ $material->category->name }}"
                                        @selected(($item->source_item_id ? $item->material_id : old('material_id', $item->material_id)) == $material->id)>{{ $material->name }}</option>
                                @endforeach
                            </select>
                            @error('material_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </label>
                        <label class="col-sm-6">{{ __('Category') }}
                            <output class="form-control bg-body-tertiary" name="category">{{ $item->source_item_id ? $materials->first()?->category->name : '' }}</output>
                        </label>
                        <label class="col-sm-6">{{ __('Condition') }}
                            <select name="condition" class="form-select @error('condition') is-invalid @enderror" required>
                                <option value="">{{ __('Choose condition') }}</option>
                                @foreach (App\Enums\ItemCondition::cases() as $condition)
                                    <option value="{{ $condition->value }}" @selected(old('condition', $item->condition?->value) === $condition->value)>{{ $condition->label() }}</option>
                                @endforeach
                            </select>
                            @error('condition')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </label>
                        <label class="col-sm-6">{{ __('Quantity') }}
                            <input name="quantity" required type="number" min="1" max="10000" class="form-control @error('quantity') is-invalid @enderror" value="{{ old('quantity', $item->quantity ?? 1) }}">
                            @error('quantity')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </label>
                        <label class="col-12">{{ __('Photos') }}
                            <input type="file" name="photos[]" @required($source) multiple accept="image/jpeg,image/png,image/webp" @class(['form-control', 'is-invalid' => $errors->has('photos') || $errors->has('photos.*')])>
                            <span class="form-text">{{ $source ? __('Add at least one photo of the leftovers.') : __('Required for scraps.') }} {{ __('Choose up to five JPG, PNG or WebP images, each up to 2 MB. The first is your cover.') }}</span>
                            @if ($errors->has('photos') || $errors->has('photos.*'))
                                <div class="invalid-feedback">{{ $errors->first('photos') ?: $errors->first('photos.*') }}</div>
                            @endif
                        </label>
                        @if ($item->exists && $item->photos->isNotEmpty())
                            <div class="col-12">
                                @foreach ($item->photos as $photo)
                                    <img width="64" height="64" class="rounded object-fit-cover" alt="{{ __('Current photo :number', ['number' => $loop->iteration]) }}" src="{{ Storage::disk('public')->url($photo->path) }}">
                                @endforeach
                                <p class="form-text mb-0">{{ __('Choose new photos to replace this set, or leave the field blank to keep them.') }}</p>
                            </div>
                        @endif
                        <label class="col-12">{{ __('Description') }}
                            <textarea name="description" rows="3" required maxlength="3000" class="form-control @error('description') is-invalid @enderror">{{ old('description', $item->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </label>
                        <label class="col-12">{{ __('Project of origin (optional)') }}
                            <input name="project_of_origin" class="form-control @error('project_of_origin') is-invalid @enderror" value="{{ old('project_of_origin', $item->project_of_origin) }}">
                            @error('project_of_origin')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </label>
                        <div class="col-12 oc-form-section">
                            <h2>{{ __('Usable rectangle') }}</h2>
                            <p class="form-text mb-0">{{ __('For scraps, measure the largest intact rectangle you can cut from one piece.') }}</p>
                        </div>
                        <div class="col-md-7">
                            <div class="row g-3">
                                @foreach (['width' => __('Width (cm)'), 'height' => __('Height (cm)'), 'thickness' => __('Thickness (mm)')] as $key => $label)
                                    <label class="{{ $key === 'thickness' ? 'col-12' : 'col-6' }}">{{ $label }}
                                        <input name="{{ $key }}" type="number" class="form-control @error($key) is-invalid @enderror" required min="0.01" step="0.01"
                                               max="{{ $key === 'thickness' ? 1000 : 10000 }}" value="{{ old($key, $item->$key) }}">
                                        @error($key)
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="oc-mat oc-form-preview h-100" aria-hidden="true">
                                <div>
                                    <span class="oc-glyph mx-auto d-grid" data-preview><span style="--w: 4; --h: 3"></span></span>
                                    <p data-preview-label>{{ __('Enter width and height') }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 oc-form-section"><h2>{{ __('Weight and pickup') }}</h2></div>
                        <label class="col-sm-6">{{ __('Estimated Weight') }}
                            <output class="form-control bg-body-tertiary" name="estimate"></output>
                        </label>
                        <label class="col-sm-6">{{ __('Measured total in kg (optional)') }}
                            <input name="reported_weight" type="number" step="0.001" min="0.001" class="form-control @error('reported_weight') is-invalid @enderror" value="{{ old('reported_weight', $item->reported_weight) }}">
                            @error('reported_weight')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </label>
                        <label class="col-sm-6">{{ __('Pickup spot on campus') }}
                            <input name="pickup_spot" class="form-control @error('pickup_spot') is-invalid @enderror" required value="{{ old('pickup_spot', $item->pickup_spot) }}">
                            @error('pickup_spot')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </label>
                        <label class="col-sm-6">{{ __('Available until (optional)') }}
                            <input name="available_until" type="date" min="{{ today()->toDateString() }}" class="form-control @error('available_until') is-invalid @enderror" value="{{ old('available_until', $item->available_until?->toDateString()) }}">
                            @error('available_until')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </label>
                        <div class="col-12 oc-form-section"><button class="btn btn-primary btn-lg">{{ $item->exists ? __('Save changes') : __('Publish item') }}</button></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
    const form = document.currentScript.previousElementSibling.querySelector('form');
    const preview = form.querySelector('[data-preview] > span');
    const previewLabel = form.querySelector('[data-preview-label]');
    function updateEstimate() {
        const fields = form.elements;
        const material = fields.material_id.selectedOptions[0].dataset;
        fields.category.value = material.category || @js(__('Select a material'));
        const kg = fields.width.value * fields.height.value * fields.thickness.value * fields.quantity.value * material.density / 1e7;
        const w = parseFloat(fields.width.value), h = parseFloat(fields.height.value);
        if (w > 0 && h > 0) {
            preview.style.setProperty('--w', w);
            preview.style.setProperty('--h', h);
            previewLabel.textContent = w + ' × ' + h + ' cm';
        } else {
            previewLabel.textContent = @js(__('Enter width and height'));
        }
        fields.estimate.value = kg > 0 ? kg.toLocaleString('en', { maximumFractionDigits: 6 }) + ' kg' : @js(__('Enter dimensions'));
    }
    form.addEventListener('input', updateEstimate);
    updateEstimate();
</script>
@endsection
