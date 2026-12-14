<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Access\Invitations;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * The page behind the WhatsApp "activate your account" button: the invited
 * person chooses a password, and the account is switched on.
 */
class ActivationController extends Controller
{
    public function __construct(private readonly Invitations $invitations) {}

    public function show(Request $request, string $token): View|Response
    {
        if (Auth::check()) {
            return response()->view('auth.activate-signed-in', ['current' => $request->user()], 409);
        }

        $invitation = $this->invitations->findOpen($token);

        if (! $invitation) {
            return response()->view('auth.activate-invalid', [], 410);
        }

        return view('auth.activate', [
            'token' => $token,
            'user' => $invitation->user,
            'mobile' => Phone::mask($invitation->user->mobile),
            'expires' => $invitation->expires_at,
        ]);
    }

    public function store(Request $request, string $token): RedirectResponse|Response
    {
        if (Auth::check()) {
            return response()->view('auth.activate-signed-in', ['current' => $request->user()], 409);
        }

        $invitation = $this->invitations->findOpen($token);

        if (! $invitation) {
            return response()->view('auth.activate-invalid', [], 410);
        }

        $request->validate([
            'password' => ['required', 'confirmed', 'max:128', Password::defaults()],
        ]);

        $user = $this->invitations->accept($invitation, $request->input('password'));

        $request->session()->regenerate();

        return redirect()->route('login')
            ->withInput(['login' => $user->username])
            ->with('success', "Your account is active. Sign in as {$user->username} with your new password.");
    }
}
