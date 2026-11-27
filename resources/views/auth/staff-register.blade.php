@extends('layouts.auth-split')
@section('title', 'Set up your Staff account')
@section('auth-card-class', 'split-auth-container-wide')

@section('content')
<p class="split-eyebrow">STAFF REGISTRATION</p>
<h1 class="split-heading">Register as Municipal Staff</h1>
<p class="split-lead">Enter your official details to register. Staff accounts require email verification and municipal approval.</p>

<form method="POST" action="{{ route('staff.register.attempt') }}" novalidate data-server-validation>
    @csrf
    <div class="split-grid-2">
        <div class="split-field">
            <label for="first_name">First name</label>
            <input id="first_name" type="text" name="first_name" value="{{ old('first_name') }}" required autofocus placeholder="First name">
            @error('first_name')<div class="split-error">{{ $message }}</div>@enderror
        </div>
        <div class="split-field">
            <label for="last_name">Last name</label>
            <input id="last_name" type="text" name="last_name" value="{{ old('last_name') }}" required placeholder="Last name">
            @error('last_name')<div class="split-error">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="split-field">
        <label for="email">Official email address</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required placeholder="name@municipality.gov.ph">
        @error('email')<div class="split-error">{{ $message }}</div>@enderror
    </div>

    <div class="split-field">
        <label for="employee_id">Government employee ID</label>
        <input id="employee_id" type="text" name="employee_id" value="{{ old('employee_id') }}" required placeholder="Your employee ID">
        @error('employee_id')<div class="split-error">{{ $message }}</div>@enderror
    </div>

    <div class="split-field">
        <label for="password">Password</label>
        <div class="password-wrap">
            <input id="password" type="password" name="password" minlength="8" required placeholder="{{ \App\Support\PasswordPolicy::PLACEHOLDER }}" pattern="{{ \App\Support\PasswordPolicy::PATTERN }}" title="{{ \App\Support\PasswordPolicy::TITLE }}">
            <button type="button" class="password-toggle" data-password-toggle="password">Show</button>
        </div>
        <div class="split-hint">Use at least 8 characters. A unique passphrase works best.</div>
        @error('password')<div class="split-error">{{ $message }}</div>@enderror
    </div>

    <label class="split-check">
        <input id="terms" type="checkbox" name="terms" value="1" @checked(old('terms')) required>
        <span>I agree to the <a href="{{ route('terms.show') }}" data-legal-dialog="terms-dialog">Terms of use</a> and <a href="{{ route('privacy.show') }}" data-legal-dialog="privacy-dialog">Privacy policy</a>.</span>
    </label>
    @error('terms')<div class="split-error" style="margin:-12px 0 12px">{{ $message }}</div>@enderror

    <button type="submit" class="split-btn split-btn-navy">Continue to email verification</button>
</form>

<p class="split-footnote" style="margin-top:16px">
    Already have an account? <a class="split-link" href="{{ route('login') }}">Sign in</a>
</p>
<p class="split-footnote">
    Staff accounts require municipal approval. An employee ID alone does not grant access.
</p>
@endsection
