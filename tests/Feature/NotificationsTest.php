<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_in_messages_show_as_a_top_right_popup_not_in_the_card(): void
    {
        $this->withSession(['success' => 'We sent a 4-character code to your WhatsApp.'])
            ->get('/login')
            ->assertOk()
            ->assertSee('data-notify-stack', false)
            ->assertSee('data-notify-timeout="30"', false)
            ->assertSee('We sent a 4-character code to your WhatsApp.')
            ->assertDontSee('secure-flash', false);
    }

    public function test_panel_messages_use_the_same_popup(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['warning' => 'Heads up'])
            ->get('/home')
            ->assertSee('zn zn--warning', false)
            ->assertSee('data-notify-timeout="30"', false)
            ->assertDontSee('app-toast', false);
    }
}
