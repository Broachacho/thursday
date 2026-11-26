@extends($user->isAdmin() ? 'layouts.admin' : ($user->isSbMember() ? 'layouts.staff' : 'layouts.citizen'))
@section('title', 'Account Settings')
@section('heading', 'Account Settings')
@section('lead', 'Update your account password.')

@section('content')
@unless($user->isAdmin())
<h1 class="account-page-title">Account Settings</h1>
<p class="lead">Update your account password.</p>
@endunless
@if(session('status') && ! $user->isAdmin() && ! $user->isSbMember())
<div class="account-settings-status" role="status">{{ session('status') }}</div>
@endif
<section class="card account-settings-card">
  <h2>Change password</h2>
  <p class="muted small">For {{ $user->email ?: $user->username }}</p>
  <form method="POST" action="{{ route('account.settings.update') }}" class="stack account-password-form">
    @csrf
    @method('PUT')
    <div class="field">
      <label for="current_password">Current password</label>
      <input id="current_password" type="password" name="current_password" autocomplete="current-password" required>
      @error('current_password')<div class="account-field-error" role="alert">{{ $message }}</div>@enderror
    </div>
    <div class="field">
      <label for="password">New password</label>
      <input id="password" type="password" name="password" minlength="8" autocomplete="new-password" required>
      <div class="hint">Use at least 8 characters, including a number and symbol.</div>
      @error('password')<div class="account-field-error" role="alert">{{ $message }}</div>@enderror
    </div>
    <div class="field">
      <label for="password_confirmation">Confirm new password</label>
      <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required>
    </div>
    <div class="account-settings-actions">
      <button type="submit" class="btn primary">Update password</button>
      <span class="muted small">{{ $user->password_changed_at ? 'Last updated '.$user->password_changed_at->diffForHumans() : 'Never updated' }}</span>
    </div>
  </form>
</section>
<p class="foot-note">Changing your password will sign you out of other sessions.</p>
@endsection
