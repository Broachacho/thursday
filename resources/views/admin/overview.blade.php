{{-- Admin home page: account details, role, and the latest activity. --}}
@extends('layouts.admin')
@section('title', 'Administration')
@section('heading', 'Administration')
@section('lead', 'A little control. Everything in one place.')

@section('content')
{{-- Account --}}
<section class="card">
    <div class="card-head">
        <h2>Account</h2>
        <span class="pill {{ $user->is_active ? 'green' : 'grey' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
    </div>
    <div class="grid-2">
        <div><div class="label">Account name</div><div class="value">{{ $user->name }}</div></div>
        <div><div class="label">Email address</div><div class="value">{{ $user->email }}</div></div>
    </div>
    <div class="row-split top-rule">
        <div>
            <div class="value-sm">Password</div>
            <div class="muted small">••••••••••••&nbsp; · &nbsp;{{ $user->password_changed_at ? 'Updated '.$user->password_changed_at->diffForHumans() : 'Never changed' }}</div>
        </div>
    </div>
</section>

{{-- Role (fixed) --}}
<section class="card">
    <div class="card-head"><h2>Role</h2></div>
    <div class="row-split">
        <span class="tag">{{ $user->roleLabel() }}</span>
        <span class="muted small">Can review the audit trail, check accounts, and remove accounts.</span>
    </div>
</section>

@if($user->isAdmin())
@php
    $displayMinMonths = old('recurring_min_months', $recurringMinMonths);
    $displayMinReports = old('recurring_min_reports_per_month', $recurringMinReportsPerMonth);
    if (! is_scalar($displayMinMonths)) $displayMinMonths = $recurringMinMonths;
    if (! is_scalar($displayMinReports)) $displayMinReports = $recurringMinReportsPerMonth;
@endphp
<section class="card recurring-settings-card" aria-labelledby="recurring-settings-title">
    <div class="recurring-settings-heading">
        <div>
            <span class="recurring-settings-kicker">WORKSPACE RULE</span>
            <h2 id="recurring-settings-title">Recurring issue</h2>
            <p class="muted small">Customize when a pattern of citizen concerns is highlighted as recurring.</p>
        </div>
        <span class="recurring-settings-badge"><span aria-hidden="true">↻</span> Detection settings</span>
    </div>

    <form method="POST" action="{{ route('admin.settings.recurring-threshold') }}">
        @csrf
        @method('PUT')
        <div class="recurring-settings-grid">
            <div class="recurring-setting-control">
                <label for="recurring-min-months">Minimum distinct months</label>
                <div class="recurring-setting-input">
                    <input id="recurring-min-months" name="recurring_min_months" type="number" min="2" max="6" step="1" value="{{ $displayMinMonths }}" required>
                    <span>months</span>
                </div>
                <p>Choose 2 to 6 separate months for the same issue.</p>
                @error('recurring_min_months')<div class="field-error" role="alert">{{ $message }}</div>@enderror
            </div>

            <div class="recurring-setting-control">
                <label for="recurring-min-reports">Reports needed per month</label>
                <div class="recurring-setting-input">
                    <input id="recurring-min-reports" name="recurring_min_reports_per_month" type="number" min="1" max="10" step="1" value="{{ $displayMinReports }}" required>
                    <span>reports</span>
                </div>
                <p>Choose 1 to 10 reports in each month; set 1 to count any report.</p>
                @error('recurring_min_reports_per_month')<div class="field-error" role="alert">{{ $message }}</div>@enderror
            </div>

            <aside class="recurring-rule-preview" aria-live="polite">
                <span class="recurring-rule-icon" aria-hidden="true">↻</span>
                <div>
                    <b>How it works</b>
                    <p>An issue is highlighted after it appears in <strong>{{ $displayMinMonths }}</strong> distinct months, with at least <strong>{{ $displayMinReports }}</strong> report(s) in each.</p>
                </div>
            </aside>
        </div>
        @if($errors->has('recurring_min_months') || $errors->has('recurring_min_reports_per_month'))
            <div class="flash err recurring-settings-error" role="alert">Please review the recurring issue settings above.</div>
        @endif
        <div class="recurring-settings-actions">
            <a class="btn" href="{{ route('admin.environment.index') }}">Manage concern categories</a>
            <button type="submit" class="btn primary">Save recurring rule</button>
        </div>
    </form>
</section>
@endif

{{-- Activity: the 2 newest log entries, with tabs to switch between Audit trail and History --}}
@if($user->isAdmin())
<section class="card">
    <div class="card-head">
        <h2>Activity</h2>
        <a class="link" href="{{ route('admin.audit.index', ['tab' => $tab]) }}">View all activity →</a>
    </div>
    <div class="tabs">
        <a href="{{ route('admin.overview', ['tab' => 'audit']) }}" class="{{ $tab === 'audit' ? 'active' : '' }}">Audit trail</a>
        <a href="{{ route('admin.overview', ['tab' => 'history']) }}" class="{{ $tab === 'history' ? 'active' : '' }}">History</a>
    </div>
    @forelse($activity as $log)
        <div class="row-split {{ $loop->first ? '' : 'top-rule' }} act">
            <div>
                <div class="value-sm">{{ $log->event }}</div>
                <div class="muted small">{{ $log->actor_name }}{{ $log->detail ? ' · '.$log->detail : '' }}</div>
            </div>
            <div class="muted small">{{ $log->when_label }}</div>
        </div>
    @empty
        <p class="muted small">Nothing recorded yet.</p>
    @endforelse
</section>
@endif

@endsection
