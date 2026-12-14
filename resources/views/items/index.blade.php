@extends('layouts.app')
@section('title', 'Find materials · Offcut')
@section('content')
    <h1>Find materials</h1>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4 mb-4">
        @forelse ($items as $item)
            <div class="col">@include('items.card')</div>
        @empty
            <p>No matching items yet.</p>
        @endforelse
    </div>
    {{ $items->links() }}
@endsection
