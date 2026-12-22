<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Office;
use App\Models\Position;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered()
    {
        if (! Features::enabled(Features::registration())) {
            return $this->markTestSkipped('Registration support is not enabled.');
        }

        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_registration_screen_cannot_be_rendered_if_support_is_disabled()
    {
        if (Features::enabled(Features::registration())) {
            return $this->markTestSkipped('Registration support is enabled.');
        }

        $response = $this->get('/register');

        $response->assertStatus(404);
    }

    public function test_new_users_can_register()
    {
        if (! Features::enabled(Features::registration())) {
            return $this->markTestSkipped('Registration support is not enabled.');
        }

        $campus = Campus::create(['name' => 'Test Campus']);
        $response = $this->post('/register', [
            'first_name' => 'Test',
            'last_name' => 'User',
            'full_name' => 'Test User',
            'email' => 'test@sksu.edu.ph',
            'contact_number' => '09123456789',
            'campus_id' => $campus->id,
            'office_id' => Office::create(['name' => 'Finance', 'code' => 'FIN', 'campus_id' => $campus->id])->id,
            'position_id' => Position::create(['code' => 'A', 'description' => 'Assistant'])->id,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertAuthenticated();
        $this->assertSame('TEST USER', auth()->user()->name);
        $response->assertRedirect(RouteServiceProvider::HOME);
    }
}
