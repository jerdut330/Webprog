@extends('layouts.app')
@section('title', 'Notifications · Offcut')
@section('content')
    <h1 class="mb-4">Notifications</h1>
    <div class="list-group mb-3">
        @forelse ($notifications as $notification)
            @php($item = $items->get($notification->data['item_id']))
            <div class="list-group-item d-flex justify-content-between flex-wrap gap-2 py-3">
                <div>
                    <strong>{{ $notification->data['message'] }}</strong> ·
                    @if ($item)
                        <a href="{{ route('items.show', $item) }}">{{ $item->title }}</a>
                    @else
                        Item unavailable
                    @endif
                </div>
                <small class="text-body-secondary">{{ $notification->created_at->format('j M Y, H:i') }}</small>
            </div>
        @empty
            <p class="text-body-secondary">Your inbox is empty. Updates about requests and pickups will appear here.</p>
        @endforelse
    </div>
    {{ $notifications->links() }}
@endsection
