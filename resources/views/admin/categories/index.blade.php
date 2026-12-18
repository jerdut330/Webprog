@extends('admin.layout')
@section('title', __('Categories').' · Offcut')
@section('adminContent')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="mb-0">{{ __('Categories') }}</h1>
        <a class="btn btn-primary" href="{{ route('admin.categories.create') }}">{{ __('Add Category') }}</a>
    </div>

    @if ($categories->isNotEmpty())
        <div class="table-responsive mb-3">
            <table class="table align-middle">
                <thead>
                    <tr><th scope="col">{{ __('Category') }}</th><th scope="col">{{ __('Materials') }}</th><th scope="col">{{ __('Actions') }}</th></tr>
                </thead>
                <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <th scope="row">{{ $category->name }}</th>
                            <td>{{ $category->materials_count }}</td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.categories.edit', $category) }}"
                                       aria-label="Rename {{ $category->name }}">{{ __('Rename category') }}</a>
                                    @if ($category->materials_count === 0)
                                        <form method="post" action="{{ route('admin.categories.destroy', $category) }}"
                                              onsubmit="return confirm({{ Js::from(__('Remove this Category?')) }})">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" aria-label="Remove {{ $category->name }}">{{ __('Remove category') }}</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $categories->links() }}
    @else
        <p>{{ __('There are no Categories.') }}</p>
    @endif
@endsection
