<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_root_url_sends_guests_to_sign_in(): void
    {
        $this->get('/')->assertRedirect('/login');
    }
}
