@extends('layouts.app')
@section('title', 'Notifications · Offcut')
@section('content')
    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-4">
        <h1 class="mb-0">Notifications</h1>
        @if ($hasUnread)
            <form method="post" action="{{ route('notifications.read') }}">
                @csrf
                <button class="btn btn-outline-secondary btn-sm">Mark all as read</button>
            </form>
        @endif
    </div>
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
                <div>
                    @unless ($notification->read_at)
                        <span class="badge text-bg-primary">Unread</span>
                    @endunless
                    <small class="text-body-secondary">{{ $notification->created_at->format('j M Y, H:i') }}</small>
                </div>
            </div>
        @empty
            <p class="text-body-secondary">Your inbox is empty. Updates about requests and pickups will appear here.</p>
        @endforelse
    </div>
    {{ $notifications->links() }}
@endsection
