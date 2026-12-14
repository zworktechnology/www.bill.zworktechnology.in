<?php

namespace Tests\Feature\Auth;

use App\Models\TrustedDevice;
use App\Services\Auth\TrustedDevices;

class RememberDeviceTest extends AuthTestCase
{
    /** Sign in with password + code; returns the trusted-device cookie value if one was set. */
    private function signIn($user, bool $remember): ?string
    {
        $code = $this->passPasswordStep($user);

        $response = $this->post('/login/verify', ['code' => $code, 'remember_device' => $remember ? '1' : null]);
        $response->assertRedirect(route('home'));

        // Decrypted value, as the browser would send it back (withCookie() re-encrypts it).
        return $response->getCookie(TrustedDevices::COOKIE)?->getValue();
    }

    private function freshLogin($user, ?string $cookie)
    {
        auth()->logout();
        $this->flushSession();
        $req = $cookie ? $this->withCookie(TrustedDevices::COOKIE, $cookie) : $this;

        return $req->post('/login', ['login' => $user->username, 'password' => self::PASSWORD]);
    }

    public function test_code_page_offers_remember_for_15_days(): void
    {
        $user = $this->makeUser();
        $this->passPasswordStep($user);

        $this->get('/login/verify')->assertSee('Remember this device for 15 days');
    }

    public function test_remembered_browser_skips_the_code_but_still_needs_the_password(): void
    {
        $user = $this->makeUser();
        $cookie = $this->signIn($user, remember: true);

        $this->assertNotNull($cookie);
        $this->assertSame(1, TrustedDevice::where('user_id', $user->id)->count());
        $this->assertTrue(TrustedDevice::first()->expires_at->between(now()->addDays(14), now()->addDays(15)->addMinute()));
        $sent = count($this->whatsapp->sent);

        $this->freshLogin($user, $cookie)->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
        $this->assertCount($sent, $this->whatsapp->sent, 'no new WhatsApp code');

        // Wrong password is still refused on a remembered browser.
        auth()->logout();
        $this->flushSession();
        $this->withCookie(TrustedDevices::COOKIE, $cookie)
            ->post('/login', ['login' => $user->username, 'password' => 'wrong'])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_without_ticking_the_code_is_asked_every_time(): void
    {
        $user = $this->makeUser();
        $this->assertNull($this->signIn($user, remember: false));

        $this->freshLogin($user, null)->assertRedirect(route('login.otp'));
        $this->assertGuest();
    }

    public function test_cookie_is_bound_to_its_user_and_cannot_be_forged(): void
    {
        $user = $this->makeUser();
        $cookie = $this->signIn($user, remember: true);
        $other = $this->makeUser(['username' => 'ravi', 'email' => 'ravi@example.test', 'mobile' => '9123456789']);

        auth()->logout();
        $this->flushSession();
        $this->withCookie(TrustedDevices::COOKIE, $cookie)
            ->post('/login', ['login' => 'ravi', 'password' => self::PASSWORD])->assertRedirect(route('login.otp'));

        [$selector] = explode(':', $cookie);
        $this->freshLogin($user, $selector.':'.str_repeat('a', 48))->assertRedirect(route('login.otp'));
        $this->assertGuest();
    }

    public function test_expired_trust_is_ignored(): void
    {
        $user = $this->makeUser();
        $cookie = $this->signIn($user, remember: true);
        TrustedDevice::query()->update(['expires_at' => now()->subMinute()]);

        $this->freshLogin($user, $cookie)->assertRedirect(route('login.otp'));
        $this->assertSame(0, TrustedDevice::count());
    }

    public function test_password_change_forgets_other_remembered_browsers(): void
    {
        $user = $this->makeUser();
        $this->signIn($user, remember: true);
        TrustedDevice::create(['user_id' => $user->id, 'selector' => str_repeat('b', 24), 'token_hash' => hash('sha256', 'x'), 'expires_at' => now()->addDays(5)]);

        $this->actingAs($user)->put('/account/password', [
            'current_password' => self::PASSWORD, 'password' => 'Brand-New-Pass-77', 'password_confirmation' => 'Brand-New-Pass-77',
        ]);

        $this->assertSame(0, TrustedDevice::where('selector', str_repeat('b', 24))->count());
    }

    public function test_forget_all_from_the_sessions_page(): void
    {
        $user = $this->makeUser();
        TrustedDevice::create(['user_id' => $user->id, 'selector' => str_repeat('c', 24), 'token_hash' => hash('sha256', 'x'), 'expires_at' => now()->addDays(5)]);

        $this->actingAs($user)->get('/account/sessions')->assertSee('1 remembered browser');
        $this->actingAs($user)->delete('/account/trusted-devices')->assertSessionHas('success');
        $this->assertSame(0, TrustedDevice::count());
    }
}
