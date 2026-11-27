@extends('layouts.admin')
@section('title','Accounts')
@section('heading','Accounts')
@section('lead','Create and manage citizen and Sangguniang Bayan accounts.')

@section('content')
@if($errors->has('citizen_import'))
<div class="flash err" role="alert">{{ $errors->first('citizen_import') }}</div>
@endif
@if($errors->has('committee'))
<div class="flash err" role="alert">{{ $errors->first('committee') }}</div>
@endif
<form class="card account-filters" method="GET">
  <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search name, username or email" aria-label="Search accounts">
  <select name="role" aria-label="Filter by role"><option value="">All roles</option><option value="citizen" @selected($filters['role']==='citizen')>Citizen</option><option value="sb_member" @selected($filters['role']==='sb_member')>SB member</option><option value="admin" @selected($filters['role']==='admin')>Administrator</option></select>
  <select name="status" aria-label="Filter by status"><option value="">All statuses</option><option value="active" @selected($filters['status']==='active')>Active</option><option value="pending" @selected($filters['status']==='pending')>Pending</option><option value="declined" @selected($filters['status']==='declined')>Declined</option><option value="deactivated" @selected($filters['status']==='deactivated')>Deactivated</option></select>
  <button type="submit" class="btn">Filter</button>
  <a class="btn" href="{{ route('admin.members.index') }}">Reset</a>
</form>
<section class="card">
  <div class="card-head">
      <div>
        <h2>Committee assignments</h2>
        <p class="muted small">Each SB member can be assigned to one committee. Changes save automatically.</p>
      </div>
    </div>
    <div class="committee-assignment-list" id="committee-assignments">
      @forelse($sbMembers as $member)
        <form class="committee-assignment-row" method="POST" action="{{ route('admin.members.committee', $member) }}" data-committee-assignment>
          @csrf
          @method('PUT')
          <div class="committee-assignment-member">
            <b>{{ $member->name }}</b>
            <span class="muted small">{{ $member->username }} · {{ ucfirst($member->status ?: ($member->is_active ? 'active' : 'deactivated')) }}</span>
          </div>
          <select name="committee" aria-label="Committee for {{ $member->name }}">
            <option value="">Unassigned</option>
            @foreach(config('admin.committees') as $key => $committee)
              <option value="{{ $key }}" @selected(($member->committees[0] ?? '') === $key)>{{ $committee['name'] }}</option>
            @endforeach
          </select>
        </form>
      @empty
        <p class="muted small">No SB member accounts are available.</p>
      @endforelse
  </div>
  </section>
  <section class="card">
    <div class="card-head">
      <h2>All accounts</h2>
      <div class="members-actions">
        <a class="btn" href="{{ route('admin.members.import-template') }}">CSV template</a>
        <button type="button" class="btn" data-open="importCitizens">Import citizens CSV</button>
    </div>
    </div>
  <table class="table responsive-table" data-sortable>
    <caption>All system accounts</caption>
    <thead><tr><th scope="col" data-sort-type="text">Account</th><th scope="col" data-sort-type="text">Username</th><th scope="col" data-sort-type="text">Role</th><th scope="col" data-sort-type="text">Status</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    @forelse($members as $member)
      <tr>
        <td data-label="Account"><div class="value-sm">{{ $member->name }}</div><div class="muted small">{{ $member->email ?: $member->mobile }}</div></td>
        <td data-label="Username">{{ $member->username }}</td>
        <td data-label="Role">
          <div class="account-role-cell">
            <span class="tag">{{ $member->roleLabel() }}</span>
            @if($member->role === 'citizen')
              <span class="muted small account-role-meta">{{ $member->is_victoria_masterlist ? 'Victoria masterlist' : 'Not on Victoria masterlist' }}</span>
            @endif
          </div>
        </td>
        <td data-label="Status"><span class="pill {{ $member->is_active?'green':'grey' }}">{{ ucfirst($member->status ?: ($member->is_active?'active':'deactivated')) }}</span></td>
        <td data-label="Actions">
          <details class="row-actions">
            <summary class="btn small-btn" aria-label="Actions for {{ $member->name }}">Actions</summary>
            <div class="row-actions-menu">
              <button type="button" class="btn small-btn" data-open="edit-{{ $member->id }}">Edit</button>
              @if($member->isSbMember() && $member->status === 'pending')
                <form method="POST" action="{{ route('admin.members.approve',$member) }}">@csrf<button type="submit" class="btn small-btn">Approve</button></form>
                <form method="POST" action="{{ route('admin.members.decline',$member) }}">@csrf<button type="submit" class="btn small-btn danger">Decline</button></form>
              @elseif(!($member->isAdmin() && $member->id===auth()->id()))
                @if(! $member->is_active)<button type="button" class="btn small-btn danger" data-open="hard-{{ $member->id }}">Delete</button>@endif
              @endif
              <button type="button" class="btn small-btn" data-open="change-password-{{ $member->id }}">Change password</button>
            </div>
          </details>
        </td>
      </tr>
    @empty<tr><td colspan="5" class="empty">No accounts match the filters.</td></tr>@endforelse
    </tbody>
  </table>
</section>
<section class="card"><h2>Activity summary</h2><p class="muted small">Latest 10 account actions.</p>
@forelse($activity as $log)<div class="top-rule act"><b>{{ $log->event }}</b><div class="muted small">{{ $log->actor_name }} · {{ $log->detail }}</div><div class="muted small">{{ $log->created_at->format('j M Y, h:i A') }}</div></div>@empty<p class="muted">No activity recorded yet.</p>@endforelse
</section>

@foreach($members as $member)
<dialog id="edit-{{ $member->id }}" class="dialog">
  <form id="edit-form-{{ $member->id }}" method="POST" action="{{ route('admin.members.update',$member) }}" class="stack">@csrf @method('PUT')
    <h2>Edit {{ $member->username }}</h2>
    <div class="field"><label for="en-{{ $member->id }}">Full name *</label><input id="en-{{ $member->id }}" name="name" value="{{ $member->name }}" required></div>
    <div class="field"><label for="eu-{{ $member->id }}">Username *</label><input id="eu-{{ $member->id }}" name="username" value="{{ $member->username }}" required></div>
    <div class="field"><label for="ee-{{ $member->id }}">Email * (required for email verification)</label><input id="ee-{{ $member->id }}" type="email" name="email" value="{{ $member->email }}" required></div>
    <div class="field"><label for="em-{{ $member->id }}">Mobile (optional)</label><input id="em-{{ $member->id }}" name="mobile" value="{{ $member->mobile }}"></div>
  </form>
  <div class="edit-dialog-footer">
    @if(! in_array($member->status, ['pending', 'declined'], true) && !($member->isAdmin() && $member->id===auth()->id()))
      <form method="POST" action="{{ route('admin.members.toggle',$member) }}" class="edit-toggle-form">@csrf<button type="submit" class="btn small-btn danger">{{ $member->is_active?'Deactivate':'Reactivate' }}</button></form>
    @endif
    <div class="actions">
      <button type="button" class="btn" onclick="this.closest('dialog').close()">Cancel</button>
      <button type="submit" form="edit-form-{{ $member->id }}" class="btn primary">Save changes</button>
    </div>
  </div>
</dialog>
<dialog id="change-password-{{ $member->id }}" class="dialog">
  <form method="POST" action="{{ route('admin.members.change-password',$member) }}" class="stack">@csrf
    <h2>Change password for {{ $member->username }}</h2>
    <p class="muted">The new password takes effect immediately.</p>
    <input type="hidden" name="change_password_member_id" value="{{ $member->id }}">
    <div class="field">
      <label for="member-password-{{ $member->id }}">New password</label>
      <input id="member-password-{{ $member->id }}" type="password" name="password" minlength="8" autocomplete="new-password" required placeholder="{{ \App\Support\PasswordPolicy::PLACEHOLDER }}" pattern="{{ \App\Support\PasswordPolicy::PATTERN }}" title="{{ \App\Support\PasswordPolicy::TITLE }}">
      @error('password', 'changePassword')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
      <label for="member-password-confirmation-{{ $member->id }}">Confirm new password</label>
      <input id="member-password-confirmation-{{ $member->id }}" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required placeholder="Re-enter the new password">
    </div>
    @error('change_password_member_id', 'changePassword')<div class="error">{{ $message }}</div>@enderror
    <p class="hint">Use at least 8 characters, including letters, numbers and a special character (e.g. @ # $ !).</p>
    <div class="actions"><button type="button" class="btn" onclick="this.closest('dialog').close()">Cancel</button><button type="submit" class="btn primary">Change password</button></div>
  </form>
</dialog>
@if(! $member->is_active)
<dialog id="hard-{{ $member->id }}" class="dialog">
  <form method="POST" action="{{ route('admin.members.destroy',$member) }}" class="stack">@csrf @method('DELETE')
    <h2>Permanently delete account</h2><p class="muted">Type <b>{{ $member->username }}</b> to confirm. Deactivated accounts only.</p>
    <input type="text" name="username_confirm" required placeholder="{{ $member->username }}">
    <div class="actions"><button type="button" class="btn" onclick="this.closest('dialog').close()">Cancel</button><button type="submit" class="btn danger solid">Delete permanently</button></div>
  </form>
</dialog>
@endif
@endforeach

<dialog id="importCitizens" class="dialog dialog-wide">
  <form method="POST" action="{{ route('admin.members.import') }}" enctype="multipart/form-data" class="stack">@csrf
    <h2>Import citizen accounts</h2>
    <p class="muted small">Upload a CSV with <b>name</b> and <b>email</b> columns. Use the full name in the name column (for example, first and last name together). Emails must be unique within the CSV. Existing citizen accounts in the file are added to the Victoria masterlist; non-citizen accounts cannot be imported as citizens.</p>
    <p class="muted small">New accounts remain inactive until the citizen requests an email activation code and uses it to sign in. They will set a password after activation. Existing citizen accounts are added without changing their passwords. Limit: 20 citizens per import.</p>
    <div class="field">
      <label for="citizens-csv">CSV file *</label>
      <div class="csv-file-row">
        <div class="csv-file-picker">
          <input id="citizens-csv" class="csv-file-input" type="file" name="citizens_csv" accept=".csv,text/csv" required>
          <label for="citizens-csv" class="btn csv-file-button">Choose CSV file</label>
        </div>
        <span id="citizens-csv-name" class="muted small" aria-live="polite">No file chosen</span>
      </div>
      @error('citizens_csv')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="actions">
      <button type="button" class="btn" onclick="this.closest('dialog').close()">Cancel</button>
      <button type="submit" class="btn primary">Import citizens</button>
    </div>
  </form>
</dialog>
@push('scripts')
<script>
const citizensCsvInput=document.getElementById('citizens-csv');
const citizensCsvName=document.getElementById('citizens-csv-name');
citizensCsvInput?.addEventListener('change',()=>{
  citizensCsvName.textContent=citizensCsvInput.files?.[0]?.name||'No file chosen';
});
document.querySelectorAll('[data-committee-assignment] select').forEach((select)=>{
  select.addEventListener('change',()=>select.form.requestSubmit());
});
@if($errors->has('citizens_csv') || $errors->has('citizen_import'))
document.addEventListener('DOMContentLoaded',()=>document.getElementById('importCitizens')?.showModal());
@endif
@foreach($members as $member)
@if(old('change_password_member_id') == $member->id && $errors->getBag('changePassword')->any())
document.addEventListener('DOMContentLoaded',()=>document.getElementById('change-password-{{ $member->id }}')?.showModal());
@endif
@endforeach
</script>
@endpush
@endsection
