<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\EmailOtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Support\PasswordPolicy;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function profile(Request $request)
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function settings(Request $request)
    {
        return view('account.settings', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $request->merge([
            'username' => strtolower(trim((string) $request->input('username'))),
        ]);
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => [
                'required',
                'string',
                'max:60',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
        ], [
            'username.regex' => 'Use only letters, numbers, periods, underscores, or hyphens.',
        ]);

        $name = trim($data['name']);
        $username = $data['username'];
        $nameChanged = $name !== $user->name;

        DB::transaction(function () use ($user, $name, $username, $nameChanged) {
            $user->forceFill(['name' => $name, 'username' => $username])->save();

            if ($nameChanged) {
                foreach ($user->authoredOrdinances as $ordinance) {
                    $authorNames = $ordinance->authors()->withTrashed()->orderBy('name')->pluck('users.name');
                    $ordinance->forceFill(['published_by' => $authorNames->implode(', ')])->save();
                }
            }
        });

        AuditLogger::security('Account profile updated', $user->username, $user);

        return redirect()->route('account.settings')->with('status', 'Account name and username updated.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', PasswordPolicy::rule()],
        ], [
            'current_password.current_password' => 'Your current password is incorrect.',
            'password.different' => 'Choose a password you have not used just now.',
            'password.confirmed' => 'The two new passwords do not match.',
            'password.min' => 'Use at least 8 characters.',
        ]);

        $user = $request->user();
        $user->forceFill([
            'password' => $data['password'],
            'password_changed_at' => now(),
        ])->save();

        Auth::logoutOtherDevices($data['password']);
        AuditLogger::security('Password changed', 'Account security', $user);

        return redirect()->route('account.settings')->with('status', 'Password updated. Other sessions were signed out.');
    }

    public function sendContactCode(Request $request, EmailOtpService $emailOtpService)
    {
        $user = $request->user();
        $type = $request->validate(['type' => ['required', 'in:email,mobile']])['type'];
        $field = $type === 'email' ? 'email' : 'mobile';

        $data = $request->validate([
            'value' => [
                'required',
                $type === 'email' ? 'email' : 'string',
                'max:'.($type === 'email' ? 190 : 32),
                Rule::unique('users', $field)->ignore($user->id),
            ],
        ]);

        $deliveryEmail = $type === 'email' ? $data['value'] : $user->email;
        if (! $deliveryEmail) {
            throw ValidationException::withMessages([
                'otp' => 'Add an email address to your account before changing your mobile number.',
            ]);
        }

        $emailOtpService->send($deliveryEmail, 'account_'.$type);
        $request->session()->put('account_contact_pending', [
            'type' => $type,
            'value' => $data['value'],
            'delivery_email' => $deliveryEmail,
        ]);

        return redirect()->route('account.settings')->with('status', 'A verification code has been sent to '.$deliveryEmail.'.');
    }

    public function verifyContactCode(Request $request, EmailOtpService $emailOtpService)
    {
        $data = $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);
        $pending = $request->session()->get('account_contact_pending');

        if (! is_array($pending)
            || ! in_array($pending['type'] ?? null, ['email', 'mobile'], true)
            || empty($pending['value'])
            || empty($pending['delivery_email'])) {
            throw ValidationException::withMessages([
                'otp' => 'Request a new verification code before saving your contact details.',
            ]);
        }

        if (! $emailOtpService->verify($pending['delivery_email'], 'account_'.$pending['type'], $data['otp'])) {
            throw ValidationException::withMessages([
                'otp' => 'The verification code is invalid or has expired.',
            ]);
        }

        $user = $request->user();
        $field = $pending['type'];
        $request->merge([$field => $pending['value']]);
        $request->validate([
            $field => [
                'required',
                Rule::unique('users', $field)->ignore($user->id),
            ],
        ]);
        $user->forceFill([$field => $pending['value']]);

        if ($field === 'email') {
            $user->forceFill([
                'email_verified_at' => now(),
                'verified_at' => now(),
            ]);
        }

        $user->save();
        $request->session()->forget('account_contact_pending');
        AuditLogger::security('Contact details changed', 'Account settings', $user);

        return redirect()->route('account.settings')->with('status', ucfirst($field).' updated successfully.');
    }

    public function deactivate(Request $request)
    {
        $request->validate([
            'deactivation_password' => ['required', 'current_password'],
        ], [
            'deactivation_password.current_password' => 'Your password is incorrect.',
        ]);

        $user = $request->user();
        if ($user->isAdmin() && ! User::otherActiveAdminExists($user)) {
            throw ValidationException::withMessages([
                'deactivation_password' => 'You cannot deactivate the last active administrator account.',
            ]);
        }

        AuditLogger::security('Account deactivated', 'Account settings', $user);
        $user->delete();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Your account has been deactivated.');
    }
}
