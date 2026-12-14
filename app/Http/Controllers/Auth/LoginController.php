<?php

namespace App\Http\Controllers\Auth;

use App\Enums\OtpPurpose;
use App\Enums\OtpResult;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\AuthLogger;
use App\Services\Auth\PendingStep;
use App\Services\Auth\TrustedDevices;
use App\Services\Otp\OtpService;
use App\Services\Otp\OtpThrottledException;
use App\Services\WhatsApp\WhatsAppDeliveryException;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Step 1: username/email + password. Step 2: 4-character WhatsApp code.
 * The user is NOT authenticated until step 2 succeeds.
 */
class LoginController extends Controller
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly AuthLogger $log,
        private readonly TrustedDevices $trusted,
    ) {}

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:128'],
        ]);

        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::where($field, trim($data['login']))->first();

        // Hash even when the account doesn't exist, so response time doesn't reveal it.
        static $dummyHash;
        $dummyHash ??= Hash::make('timing-equaliser');
        $passwordOk = Hash::check($data['password'], $user?->password ?? $dummyHash);

        if (! $user || ! $passwordOk) {
            $this->log->record('login.failed', $user, ['login' => mb_substr($data['login'], 0, 100)]);

            return $this->failed('These credentials do not match our records.');
        }

        if (! $user->canSignIn()) {
            $this->log->record('login.blocked', $user);

            return $this->failed('This account is inactive. Contact your administrator.');
        }

        // Remembered browser: the password was right, skip the WhatsApp code.
        if ($this->trusted->check($user)) {
            return $this->completeLogin($request, $user, ['via' => 'remembered_device']);
        }

        $request->session()->regenerate();
        $pending = PendingStep::login($request->session());
        $pending->start($user);

        try {
            $this->otp->send($user, OtpPurpose::Login, ip: $request->ip());
        } catch (OtpThrottledException $e) {
            // A code is already on its way; let them use it.
            return redirect()->route('login.otp')->with('warning', $e->getMessage());
        } catch (WhatsAppDeliveryException) {
            $pending->clear();

            return $this->failed('We could not send your WhatsApp code right now. Please try again shortly.');
        }

        return redirect()->route('login.otp')
            ->with('success', 'We sent a 4-character code to your WhatsApp.');
    }

    public function showOtpForm(Request $request): View|RedirectResponse
    {
        $pending = PendingStep::login($request->session());

        if (! $pending->active() || ! ($user = $pending->user())) {
            return redirect()->route('login')->with('warning', 'Your sign-in session expired. Please sign in again.');
        }

        return view('auth.otp', [
            'title' => 'Verify it\'s you',
            'subtitle' => 'Enter the 4-character code we sent on WhatsApp to',
            'destination' => Phone::mask($user->mobile),
            'action' => route('login.otp.verify'),
            'resendAction' => route('login.otp.resend'),
            'cancelAction' => route('login.cancel'),
            'resendIn' => $this->otp->secondsUntilResend($user, OtpPurpose::Login),
            'rememberDays' => $this->trusted->days(),
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:12']]);

        $pending = PendingStep::login($request->session());

        if (! $pending->active() || ! ($user = $pending->user())) {
            return redirect()->route('login')->with('warning', 'Your sign-in session expired. Please sign in again.');
        }

        $result = $this->otp->verify($user, OtpPurpose::Login, $request->input('code'));

        if ($result !== OtpResult::Valid) {
            if ($result === OtpResult::Locked) {
                $pending->clear();

                return redirect()->route('login')->with('danger', $result->message().' Please sign in again.');
            }

            return back()->withErrors(['code' => $result->message()]);
        }

        $pending->clear();

        if ($request->boolean('remember_device')) {
            $this->trusted->remember($user);
        }

        return $this->completeLogin($request, $user, $request->boolean('remember_device') ? ['remembered' => true] : []);
    }

    private function completeLogin(Request $request, User $user, array $context = []): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->saveQuietly();
        $this->log->record('login.success', $user, $context);

        return redirect()->intended(route('home'));
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $pending = PendingStep::login($request->session());

        if (! $pending->active() || ! ($user = $pending->user())) {
            return redirect()->route('login')->with('warning', 'Your sign-in session expired. Please sign in again.');
        }

        try {
            $this->otp->send($user, OtpPurpose::Login, ip: $request->ip());
        } catch (OtpThrottledException $e) {
            return back()->with('warning', $e->getMessage());
        } catch (WhatsAppDeliveryException) {
            return back()->with('danger', 'We could not send your WhatsApp code right now. Please try again shortly.');
        }

        return back()->with('success', 'A new code is on its way to your WhatsApp.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        if ($user = PendingStep::login($request->session())->user()) {
            $this->otp->invalidate($user, OtpPurpose::Login);
        }

        PendingStep::login($request->session())->clear();

        return redirect()->route('login');
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->log->record('logout', $request->user());

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been signed out.');
    }

    private function failed(string $message): RedirectResponse
    {
        return back()->withInput(request()->only('login'))->withErrors(['login' => $message]);
    }
}
