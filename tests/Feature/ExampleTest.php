<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_home_requires_login_and_redirects_employees_to_the_dashboard(): void
    {
        $this->get('/')->assertRedirect(route('login'));

        $this->actingAs(new User)->get('/')->assertRedirect('/requisitioner/dashboard');
    }
}
