<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Services\Auth\AuthLogger;
use App\Services\Auth\PendingStep;
use App\Services\Otp\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly AuthLogger $log) {}

    public function show(Request $request, OtpService $otp): View
    {
        $user = $request->user();
        $pending = PendingStep::contactChange($request->session());
        $change = null;

        if ($pending->active()) {
            $type = $pending->get('type');
            $purposes = ContactController::purposes($type);
            $change = (object) [
                'type' => $type,
                'noun' => $type === 'email' ? 'email address' : 'WhatsApp number',
                'via' => $type === 'email' ? 'email' : 'WhatsApp',
                'current' => ContactController::mask($type, $type === 'email' ? $user->email : $user->mobile),
                'new' => ContactController::mask($type, $pending->get('value')),
                'current_ok' => (bool) $pending->get('current_ok'),
                'new_ok' => (bool) $pending->get('new_ok'),
                'resend_in' => max(
                    $pending->get('current_ok') ? 0 : $otp->secondsUntilResend($user, $purposes['current']),
                    $pending->get('new_ok') ? 0 : $otp->secondsUntilResend($user, $purposes['new']),
                ),
            ];
        }

        return view('account.profile', ['user' => $user, 'change' => $change]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validateWithBag('details', [
            'name' => ['required', 'string', 'min:2', 'max:100', "regex:/^[\pL\s.'-]+$/u"],
            'username' => [
                'required', 'string', 'min:3', 'max:30', 'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
        ], [
            'name.regex' => 'Name may contain letters, spaces, dots, apostrophes and hyphens only.',
            'username.regex' => 'Username may contain letters, numbers, dots, dashes and underscores only.',
        ]);

        $user->fill($data);

        if ($user->isDirty()) {
            $changed = array_keys($user->getDirty());
            $user->save();
            $this->log->record('profile.updated', $user, ['fields' => $changed]);
        }

        return redirect()->route('account.profile')->with('success', 'Profile updated.');
    }
}
