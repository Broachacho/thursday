@php
    $notificationUser = auth()->user();
    $unreadNotifications = $notificationUser->notifications()->whereNull('read_at')->count();
    $recentNotifications = $notificationUser->notifications()->latest()->limit(7)->get();
@endphp
<details class="notification-menu-wrap">
  <summary class="notification-bell" aria-label="Open notifications">
    <svg class="bell-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
      <path fill="currentColor" d="M12 22a2 2 0 0 0 2-2h-4a2 2 0 0 0 2 2Zm6-6v-5a6 6 0 0 0-5-5.91V4a1 1 0 0 0-2 0v1.09A6 6 0 0 0 6 11v5l-2 2v1h16v-1l-2-2Z"/>
    </svg>
    @if($unreadNotifications)<span class="notification-count">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>@endif
  </summary>
  <section class="notification-panel" aria-label="Recent notifications">
    <h2>Notifications</h2>
    <div class="notification-list">
      @forelse($recentNotifications as $notification)
        <article class="notification-item {{ $notification->read_at ? '' : 'unread' }}">
          <div class="notification-item-copy">
            <strong>{{ $notification->title }}</strong>
            @if($notification->message)<p>{{ $notification->message }}</p>@endif
            <time datetime="{{ $notification->created_at->toISOString() }}">{{ $notification->created_at->diffForHumans() }}</time>
          </div>
          <a href="{{ route('notifications.index') }}">View full notification</a>
        </article>
      @empty
        <p class="notification-empty">No notifications yet.</p>
      @endforelse
    </div>
    <a class="notification-see-all" href="{{ route('notifications.index') }}">See all</a>
  </section>
</details>
