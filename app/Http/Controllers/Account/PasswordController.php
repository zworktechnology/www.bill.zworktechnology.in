<?php

namespace App\Http\Controllers\Account;

use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Services\Auth\AuthLogger;
use App\Services\Auth\UserSessions;
use App\Services\Otp\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordController extends Controller
{
    /** Shown when an admin-issued temporary password must be replaced. */
    public function showForced(Request $request): View|RedirectResponse
    {
        if (! $request->user()->force_password_change) {
            return redirect()->route('home');
        }

        return view('auth.passwords.force-change');
    }

    public function update(Request $request, UserSessions $sessions, AuthLogger $log, OtpService $otp): RedirectResponse
    {
        $user = $request->user();

        $request->validateWithBag('password', [
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ], [
            'current_password.current_password' => 'Your current password is incorrect.',
            'password.different' => 'Your new password must be different from the current one.',
        ]);

        $forced = $user->force_password_change;

        $user->forceFill([
            'password' => $request->input('password'),
            'password_changed_at' => now(),
            'force_password_change' => false,
        ])->save();

        // Keep this browser signed in, sign out every other device.
        $request->session()->regenerate();
        $sessions->revoke($user, $request->session()->getId());
        $otp->invalidate($user, OtpPurpose::PasswordReset);
        $log->record('password.changed', $user, $forced ? ['forced' => true] : []);

        return $forced
            ? redirect()->route('home')->with('success', 'Password set. Welcome aboard!')
            : redirect()->route('account.security')
                ->with('success', 'Password changed. Other devices have been signed out.');
    }
}
