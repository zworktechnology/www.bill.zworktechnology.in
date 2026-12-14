<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class ContactChangeTest extends AuthTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    /** The code most recently emailed to $to. */
    private function emailedCode(string $to): ?string
    {
        $code = null;
        Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) use ($to, &$code) {
            if ($mail->hasTo($to)) {
                $code = $mail->code;
            }

            return true;
        });

        return $code;
    }

    private function codeTo(string $msisdn): ?string
    {
        $hits = array_values(array_filter($this->whatsapp->sent, fn ($m) => $m['to'] === $msisdn));

        return end($hits)['code'] ?? null;
    }

    private function wrong(?string $code): string
    {
        return $code === 'AAAA' ? 'BBBB' : 'AAAA';
    }

    public function test_mobile_change_sends_codes_to_the_current_and_the_new_number(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post('/account/contact/mobile', ['value' => '91234 56789'])->assertSessionHas('success');

        $this->assertCount(2, $this->whatsapp->sent);
        $this->assertNotNull($this->codeTo('919876543210'), 'current number');
        $this->assertNotNull($this->codeTo('919123456789'), 'new number');
        $this->assertSame('9876543210', $user->fresh()->mobile, 'not changed until verified');

        $this->actingAs($user)->get('/account/profile')->assertSee('Verify and update')->assertSee('+91 ••••••6789');

        $this->actingAs($user)->post('/account/contact-verify', [
            'code_current' => $this->codeTo('919876543210'),
            'code_new' => $this->codeTo('919123456789'),
        ])->assertSessionHas('success');

        $this->assertSame('9123456789', $user->fresh()->mobile);
        $this->assertDatabaseHas('auth_logs', ['user_id' => $user->id, 'event' => 'mobile.changed']);
    }

    public function test_email_change_sends_codes_to_the_current_and_the_new_address(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post('/account/contact/email', ['value' => '  New.Mail@Example.TEST '])->assertSessionHas('success');

        $old = $this->emailedCode('asha@example.test');
        $new = $this->emailedCode('new.mail@example.test');
        $this->assertNotNull($old);
        $this->assertNotNull($new);
        $this->assertSame([], $this->whatsapp->sent, 'email changes use email, not WhatsApp');

        $this->actingAs($user)->post('/account/contact-verify', ['code_current' => $old, 'code_new' => $new])
            ->assertSessionHas('success');

        $fresh = $user->fresh();
        $this->assertSame('new.mail@example.test', $fresh->email);
        $this->assertNotNull($fresh->email_verified_at);
        $this->assertDatabaseHas('auth_logs', ['user_id' => $user->id, 'event' => 'email.changed']);
    }

    public function test_both_codes_are_required_and_a_correct_one_is_kept(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user)->post('/account/contact/mobile', ['value' => '9123456789']);
        $current = $this->codeTo('919876543210');
        $new = $this->codeTo('919123456789');

        // Right current code, wrong new code: nothing changes, current side stays verified.
        $this->actingAs($user)->post('/account/contact-verify', ['code_current' => $current, 'code_new' => $this->wrong($new)])
            ->assertSessionHasErrorsIn('contactOtp', ['code_new'])
            ->assertSessionDoesntHaveErrors(['code_current'], null, 'contactOtp');
        $this->assertSame('9876543210', $user->fresh()->mobile);

        $this->actingAs($user)->get('/account/profile')->assertSee('Verified');

        // Only the new code is needed now.
        $this->actingAs($user)->post('/account/contact-verify', ['code_new' => $new])->assertSessionHas('success');
        $this->assertSame('9123456789', $user->fresh()->mobile);
    }

    public function test_the_new_code_alone_is_not_enough(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user)->post('/account/contact/email', ['value' => 'other@example.test']);

        $this->actingAs($user)->post('/account/contact-verify', ['code_new' => $this->emailedCode('other@example.test')])
            ->assertSessionHasErrorsIn('contactOtp', ['code_current']);

        $this->assertSame('asha@example.test', $user->fresh()->email);
    }

    public function test_codes_are_not_interchangeable(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user)->post('/account/contact/mobile', ['value' => '9123456789']);

        // Swapped codes must both fail (each is bound to its own destination and purpose).
        $this->actingAs($user)->post('/account/contact-verify', [
            'code_current' => $this->codeTo('919123456789'),
            'code_new' => $this->codeTo('919876543210'),
        ])->assertSessionHasErrorsIn('contactOtp', ['code_current', 'code_new']);

        $this->assertSame('9876543210', $user->fresh()->mobile);
    }

    public function test_mobile_validation(): void
    {
        $user = $this->makeUser();
        User::factory()->create(['mobile' => '9123456789']);

        foreach (['12345', '5123456789', '9876543210', '9123456789'] as $bad) {
            $this->actingAs($user)->post('/account/contact/mobile', ['value' => $bad])->assertSessionHasErrorsIn('mobile', ['value']);
        }
        $this->assertSame([], $this->whatsapp->sent);
    }

    public function test_email_validation(): void
    {
        $user = $this->makeUser();
        User::factory()->create(['email' => 'taken@example.test']);

        foreach (['not-an-email', 'ASHA@example.test', 'taken@example.test'] as $bad) {
            $this->actingAs($user)->post('/account/contact/email', ['value' => $bad])->assertSessionHasErrorsIn('email', ['value']);
        }

        $this->actingAs($user)->post('/account/contact/username', ['value' => 'x'])->assertNotFound();
        Mail::assertNothingSent();
    }

    public function test_failed_delivery_cancels_the_change(): void
    {
        $user = $this->makeUser();
        $this->whatsapp->fail = true;

        $this->actingAs($user)->post('/account/contact/mobile', ['value' => '9123456789'])->assertSessionHas('danger');

        $this->actingAs($user)->get('/account/profile')->assertDontSee('Verify and update');
    }

    public function test_cancel_burns_the_codes(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user)->post('/account/contact/mobile', ['value' => '9123456789']);
        $current = $this->codeTo('919876543210');
        $new = $this->codeTo('919123456789');

        $this->actingAs($user)->post('/account/contact-cancel');

        $this->actingAs($user)->post('/account/contact-verify', ['code_current' => $current, 'code_new' => $new])
            ->assertSessionHas('warning');
        $this->assertSame('9876543210', $user->fresh()->mobile);
    }

    public function test_profile_form_still_cannot_change_contacts(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->put('/account/profile', [
            'name' => 'Asha', 'username' => 'asha', 'email' => 'evil@example.test', 'mobile' => '9000000000',
        ]);

        $this->assertSame('asha@example.test', $user->fresh()->email);
        $this->assertSame('9876543210', $user->fresh()->mobile);
    }
}
