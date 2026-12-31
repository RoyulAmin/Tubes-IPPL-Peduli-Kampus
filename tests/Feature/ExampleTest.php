<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_redirects_guest_to_login_and_login_page_is_accessible(): void
    {
        $response = $this->get('/');
        $response->assertRedirect(route('login'));

        $this->get('/login')->assertStatus(200);
    }
}
