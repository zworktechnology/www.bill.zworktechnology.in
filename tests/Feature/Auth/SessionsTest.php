<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\Auth\SessionRepository;
use Illuminate\Support\Facades\DB;

class SessionsTest extends AuthTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['session.driver' => 'database']);
    }

    private function fakeSession(User $user, string $id, string $agent, int $minutesAgo = 5): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $user->id,
            'ip_address' => '203.0.113.'.random_int(1, 254),
            'user_agent' => $agent,
            'payload' => '',
            'last_activity' => now()->subMinutes($minutesAgo)->getTimestamp(),
        ]);
    }

    public function test_lists_the_users_devices_without_exposing_session_ids(): void
    {
        $user = $this->makeUser();
        $other = User::factory()->create();
        $this->fakeSession($user, 'phone-session-id-aaaaaaaaaaaaaaaaaaaa', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148 Safari/604.1');
        $this->fakeSession($user, 'old-session-id-bbbbbbbbbbbbbbbbbbbbbb', 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0', minutesAgo: 60 * 24);
        $this->fakeSession($other, 'someone-else-ccccccccccccccccccccccc', 'Mozilla/5.0 (X11; Linux) Firefox/120.0');

        $this->actingAs($user)->get('/account/sessions')
            ->assertOk()
            ->assertSee('Safari on iPhone')
            ->assertDontSee('Firefox on Linux')          // another user's session
            ->assertDontSee('Chrome on Windows')         // expired (older than session lifetime)
            ->assertDontSee('phone-session-id-aaaaaaaaaaaaaaaaaaaa');
    }

    public function test_sign_out_one_device(): void
    {
        $user = $this->makeUser();
        $this->fakeSession($user, 'phone-session-id-aaaaaaaaaaaaaaaaaaaa', 'iPhone Safari/604.1');
        $key = app(SessionRepository::class)->key('phone-session-id-aaaaaaaaaaaaaaaaaaaa');

        $this->actingAs($user)->delete("/account/sessions/{$key}")->assertSessionHas('success');

        $this->assertDatabaseMissing('sessions', ['id' => 'phone-session-id-aaaaaaaaaaaaaaaaaaaa']);
        $this->assertDatabaseHas('auth_logs', ['user_id' => $user->id, 'event' => 'session.revoked']);
    }

    public function test_cannot_sign_out_another_users_session(): void
    {
        $user = $this->makeUser();
        $other = User::factory()->create();
        $this->fakeSession($other, 'someone-else-ccccccccccccccccccccccc', 'Firefox/120.0');
        $key = app(SessionRepository::class)->key('someone-else-ccccccccccccccccccccccc');

        $this->actingAs($user)->delete("/account/sessions/{$key}")->assertSessionHas('warning');

        $this->assertDatabaseHas('sessions', ['id' => 'someone-else-ccccccccccccccccccccccc']);
    }

    public function test_sign_out_all_other_devices_needs_the_password(): void
    {
        $user = $this->makeUser();
        $other = User::factory()->create();
        $this->fakeSession($user, 'phone-session-id-aaaaaaaaaaaaaaaaaaaa', 'iPhone');
        $this->fakeSession($user, 'laptop-session-id-dddddddddddddddddddd', 'Macintosh');
        $this->fakeSession($other, 'someone-else-ccccccccccccccccccccccc', 'Firefox');

        $this->actingAs($user)->delete('/account/sessions/others', ['current_password' => 'wrong'])
            ->assertSessionHasErrorsIn('sessions', ['current_password']);
        $this->assertDatabaseHas('sessions', ['id' => 'phone-session-id-aaaaaaaaaaaaaaaaaaaa']);
        $this->assertDatabaseHas('sessions', ['id' => 'laptop-session-id-dddddddddddddddddddd']);

        $this->actingAs($user)->delete('/account/sessions/others', ['current_password' => self::PASSWORD])
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('sessions', ['id' => 'phone-session-id-aaaaaaaaaaaaaaaaaaaa']);
        $this->assertDatabaseMissing('sessions', ['id' => 'laptop-session-id-dddddddddddddddddddd']);
        $this->assertSame(1, DB::table('sessions')->where('user_id', $other->id)->count());
    }

    public function test_invalid_session_keys_are_rejected(): void
    {
        $this->actingAs($this->makeUser())->delete('/account/sessions/not-a-key')->assertNotFound();
    }
}
