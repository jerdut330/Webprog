@extends('layouts.app')
@section('title', 'Notifications · Offcut')
@section('content')
    @php($unreadCount = $notifications->whereNull('read_at')->count())
    <div class="d-flex align-items-end justify-content-between gap-3 flex-wrap mb-4">
        <div>
            <h1 class="mb-2">Notifications</h1>
            <p class="text-body-secondary mb-0">
                {{ $unreadCount ? $unreadCount.' new on this page' : 'You’re all caught up.' }}
            </p>
        </div>
        @if ($hasUnread)
            <form method="post" action="{{ route('notifications.read') }}">
                @csrf
                <button class="btn btn-outline-secondary">Mark all as read</button>
            </form>
        @endif
    </div>
    <ul class="oc-inbox mb-3">
        @forelse ($notifications as $notification)
            @php($item = $items->get($notification->data['item_id']))
            <li @class(['oc-inbox-row', 'is-unread' => ! $notification->read_at])>
                <span class="oc-inbox-dot" aria-hidden="true"></span>
                <div class="oc-inbox-text">
                    <strong>
                        @unless ($notification->read_at)<span class="visually-hidden">Unread: </span>@endunless{{ $notification->data['message'] }}
                    </strong>
                    @if ($item)
                        <a class="stretched-link" href="{{ route('items.show', $item) }}">{{ $item->title }}</a>
                    @else
                        <span class="text-body-secondary">Item unavailable</span>
                    @endif
                </div>
                <time class="oc-inbox-time" datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->format('j M Y, H:i') }}</time>
            </li>
        @empty
            <li class="offcut-empty list-unstyled">Your inbox is empty. Updates about requests and pickups will appear here.</li>
        @endforelse
    </ul>
    {{ $notifications->links() }}
@endsection
