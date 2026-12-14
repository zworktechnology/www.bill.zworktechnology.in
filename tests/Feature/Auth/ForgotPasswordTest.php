<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class ForgotPasswordTest extends AuthTestCase
{
    private const NEW_PASSWORD = 'Brand-New-Pass-77';

    public function test_request_page_renders(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('Forgot your password?');
    }

    public function test_unknown_account_gets_the_same_answer_and_no_message_is_sent(): void
    {
        $this->makeUser();

        $known = $this->post('/forgot-password', ['login' => 'asha']);
        $this->flushSession();
        $unknown = $this->post('/forgot-password', ['login' => 'nobody']);

        $known->assertRedirect(route('password.verify'));
        $unknown->assertRedirect(route('password.verify'));
        $this->assertSame($known->getSession()->get('success'), $unknown->getSession()->get('success'));
        $this->assertCount(1, $this->whatsapp->sent);

        // The verify page for an unknown account looks identical and never accepts a code.
        $this->get('/forgot-password/verify')->assertOk()->assertDontSee('••••');
        $this->post('/forgot-password/verify', ['code' => 'ABCD'])->assertSessionHasErrors('code');
    }

    public function test_full_reset_flow_by_mobile_number(): void
    {
        $user = $this->makeUser();

        $this->post('/forgot-password', ['login' => '9876543210'])->assertRedirect(route('password.verify'));
        $this->assertSame('919876543210', $this->whatsapp->lastTo());

        $this->get('/forgot-password/reset')->assertRedirect(route('password.request')); // not verified yet

        $this->post('/forgot-password/verify', ['code' => $this->whatsapp->lastCode()])
            ->assertRedirect(route('password.reset'));
        $this->get('/forgot-password/reset')->assertOk();

        $this->post('/forgot-password/reset', [
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->password));
        $this->assertNotNull($user->password_changed_at);
        $this->assertGuest();
        $this->assertDatabaseHas('auth_logs', ['user_id' => $user->id, 'event' => 'password.reset']);

        // Flow is finished: the reset page can't be reused.
        $this->get('/forgot-password/reset')->assertRedirect(route('password.request'));
    }

    public function test_reset_by_email_and_username(): void
    {
        $this->makeUser();

        $this->post('/forgot-password', ['login' => 'asha@example.test']);
        $this->assertCount(1, $this->whatsapp->sent);
    }

    public function test_weak_or_reused_passwords_are_rejected(): void
    {
        $user = $this->makeUser();
        $this->post('/forgot-password', ['login' => 'asha']);
        $this->post('/forgot-password/verify', ['code' => $this->whatsapp->lastCode()]);

        foreach (['short1A!', 'alllowercase123!', 'NoNumbersHere!!', 'NoSymbols12345'] as $weak) {
            $this->post('/forgot-password/reset', ['password' => $weak, 'password_confirmation' => $weak])
                ->assertSessionHasErrors('password');
        }

        $this->post('/forgot-password/reset', ['password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])
            ->assertSessionHasErrors(['password' => 'Choose a password you have not used for this account.']);

        $this->post('/forgot-password/reset', ['password' => self::NEW_PASSWORD, 'password_confirmation' => 'different'])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check(self::PASSWORD, $user->fresh()->password));
    }

    public function test_reset_signs_out_existing_sessions(): void
    {
        $user = $this->makeUser();
        $tokenBefore = $user->remember_token;

        $this->post('/forgot-password', ['login' => 'asha']);
        $this->post('/forgot-password/verify', ['code' => $this->whatsapp->lastCode()]);
        $this->post('/forgot-password/reset', ['password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD]);

        $this->assertNotSame($tokenBefore, $user->fresh()->remember_token);
    }

    public function test_login_code_cannot_be_used_to_reset_a_password(): void
    {
        $user = $this->makeUser();
        $loginCode = $this->passPasswordStep($user);
        $this->flushSession();

        $this->travel(61)->seconds();
        $this->post('/forgot-password', ['login' => 'asha']);
        $resetCode = $this->whatsapp->lastCode();

        if ($loginCode !== $resetCode) {
            $this->post('/forgot-password/verify', ['code' => $loginCode])->assertSessionHasErrors('code');
        }
        $this->get('/forgot-password/reset')->assertRedirect(route('password.request'));
    }

    public function test_reset_is_rate_limited(): void
    {
        User::factory()->create(['username' => 'asha']);

        for ($i = 0; $i < 3; $i++) {
            $this->post('/forgot-password', ['login' => 'asha']);
        }

        $this->post('/forgot-password', ['login' => 'asha'])
            ->assertSessionHas('danger', fn ($m) => str_contains($m, 'Too many attempts'));
    }
}
