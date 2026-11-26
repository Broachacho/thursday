<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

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

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)->numbers()->symbols()],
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
}
