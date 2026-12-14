<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AuthLog;
use App\Services\Auth\SessionRepository;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function show(Request $request, SessionRepository $sessions): View
    {
        $user = $request->user();

        return view('account.security', [
            'user' => $user,
            'maskedMobile' => Phone::mask($user->mobile),
            'sessionCount' => $sessions->supported() ? $sessions->forUser($user, $request->session()->getId())->count() : null,
            'events' => AuthLog::where('user_id', $user->id)
                ->whereIn('event', ['password.changed', 'password.reset', 'mobile.changed', 'email.changed', 'session.revoked', 'session.revoked_others', 'otp.locked', 'login.failed'])
                ->latest('id')->limit(5)->get(),
        ]);
    }
}
