<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guest_sees_visitor_login_at_root(): void
    {
        $this->withoutVite();
        $response = $this->get('/');

        $response->assertOk()->assertSee('شماره موبایل')->assertSee('کد ملی');
    }
}
