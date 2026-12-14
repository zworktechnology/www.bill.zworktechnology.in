<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\WhatsApp\OtpSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AuthTestCase extends TestCase
{
    use RefreshDatabase;

    protected FakeOtpSender $whatsapp;

    protected const PASSWORD = 'Correct-Horse-42';

    protected function setUp(): void
    {
        parent::setUp();

        $this->whatsapp = new FakeOtpSender;
        $this->app->instance(OtpSender::class, $this->whatsapp);
    }

    protected function makeUser(array $attributes = []): User
    {
        return User::factory()->create($attributes + [
            'username' => 'asha',
            'email' => 'asha@example.test',
            'mobile' => '9876543210',
            'password' => self::PASSWORD,
        ]);
    }

    /** Complete step 1 and return the code that was "sent". */
    protected function passPasswordStep(User $user): string
    {
        $this->post('/login', ['login' => $user->username, 'password' => self::PASSWORD])
            ->assertRedirect(route('login.otp'));

        return $this->whatsapp->lastCode();
    }
}
