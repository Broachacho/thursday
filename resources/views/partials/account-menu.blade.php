@php
    $accountNameParts = collect(preg_split('/\s+/', trim($accountUser->name)))->filter();
    $accountInitials = $accountNameParts->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp
<details class="account-menu-wrap">
  <summary class="account-menu-btn" aria-label="Open account menu"><span></span><span></span><span></span></summary>
  <div class="account-menu">
    <div class="account-menu-profile">
      <span class="account-avatar" aria-hidden="true">{{ $accountInitials ?: 'U' }}</span>
      <span class="account-menu-identity">
        <strong>{{ $accountUser->name }}</strong>
        <span class="account-role">{{ $accountUser->roleLabel() }}</span>
        <span class="account-email">{{ $accountUser->email ?: $accountUser->mobile }}</span>
      </span>
    </div>
    <nav class="account-menu-links" aria-label="Account">
      <a class="account-menu-link" href="{{ route('account.profile') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-8 9a8 8 0 0 1 16 0"/></svg>
        <span>My Profile</span>
      </a>
      @unless($accountUser->isAdmin())
        <a class="account-menu-link" href="{{ route('account.settings') }}">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Zm8 4a8 8 0 0 0-.1-1.3l1.5-1.2-1.5-2.6-1.8.6a8 8 0 0 0-2.2-1.3L15.6 4h-3.1l-.4 2.2a8 8 0 0 0-2.2 1.3l-1.8-.6-1.5 2.6 1.5 1.2A8 8 0 0 0 8 12c0 .4 0 .9.1 1.3l-1.5 1.2 1.5 2.6 1.8-.6a8 8 0 0 0 2.2 1.3l.4 2.2h3.1l.4-2.2a8 8 0 0 0 2.2-1.3l1.8.6 1.5-2.6-1.5-1.2A8 8 0 0 0 20 12Z"/></svg>
          <span>Account Settings</span>
        </a>
      @endunless
    </nav>
    <label class="account-menu-theme" for="accountThemeToggle">
      <span>Dark Mode</span>
      <span class="account-theme-switch">
        <input id="accountThemeToggle" type="checkbox" data-theme-toggle>
        <span aria-hidden="true"></span>
      </span>
    </label>
    <form method="POST" action="{{ route('logout') }}" class="account-menu-signout">
      @csrf
      <button type="submit">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17v-2h4V9h-4V7l-5 5 5 5Zm9-14H5a2 2 0 0 0-2 2v4h2V5h14v14H5v-4H3v4a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2Z"/></svg>
        <span>Sign out</span>
      </button>
    </form>
  </div>
</details>
