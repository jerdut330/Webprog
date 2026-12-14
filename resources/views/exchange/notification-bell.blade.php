@auth
    @php($unread = auth()->user()->unreadNotifications()->count())
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('notifications.index') }}"
       aria-label="{{ $unread ? 'Notifications, '.$unread.' unread' : 'Notifications' }}">
        <span aria-hidden="true">🔔</span>
        Notifications
        @if ($unread)
            <span class="badge rounded-pill text-bg-primary" aria-hidden="true">{{ $unread }}</span>
        @endif
    </a>
@endauth
