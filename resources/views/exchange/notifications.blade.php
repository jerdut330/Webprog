@extends('layouts.app')
@section('title', __('Notifications').' · Offcut')
@section('content')
    @php($unreadCount = $notifications->whereNull('read_at')->count())
    <div class="d-flex align-items-end justify-content-between gap-3 flex-wrap mb-4">
        <div>
            <h1 class="mb-2">{{ __('Notifications') }}</h1>
            <p class="text-body-secondary mb-0">
                {{ $unreadCount ? __(':count new on this page', ['count' => $unreadCount]) : __('You’re all caught up.') }}
            </p>
        </div>
        @if ($hasUnread)
            <form method="post" action="{{ route('notifications.read') }}">
                @csrf
                <button class="btn btn-outline-secondary">{{ __('Mark all as read') }}</button>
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
                        @unless ($notification->read_at)<span class="visually-hidden">{{ __('Unread:') }} </span>@endunless{{ __($notification->data['message']) }}
                    </strong>
                    @if ($item)
                        <a class="stretched-link" href="{{ route('items.show', $item) }}">{{ $item->title }}</a>
                    @else
                        <span class="text-body-secondary">{{ __('Item unavailable') }}</span>
                    @endif
                </div>
                <time class="oc-inbox-time" datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->translatedFormat('j M Y, H:i') }}</time>
            </li>
        @empty
            <li class="offcut-empty list-unstyled">{{ __('Your inbox is empty. Updates about requests and pickups will appear here.') }}</li>
        @endforelse
    </ul>
    {{ $notifications->links() }}
@endsection
