<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_password_form_has_a_submit_button()
    {
        $this->app['env'] = 'local';

        $page = new \DOMDocument;
        @$page->loadHTML($this->get('/login')->getContent());
        $buttons = (new \DOMXPath($page))->query('//form[.//input[@name="password"]]//button[@type="submit"]');

        $this->assertCount(1, $buttons);
    }

    public function test_staging_login_offers_only_email_and_password()
    {
        $this->app['env'] = 'staging';

        $this->get('/login')
            ->assertSee('name="password"', false)
            ->assertDontSee('auth/google')
            ->assertDontSee('Login as');
    }

    public function test_production_login_offers_only_google()
    {
        $this->app['env'] = 'production';

        $this->get('/login')
            ->assertDontSee('name="password"', false)
            ->assertSee('auth/google');
    }

    public function test_guests_cannot_download_records()
    {
        $paths = ['/export/cost-center', '/reports/generate-wfp-ppmp', '/fund-allocation-batch', '/blade-view', '/attachments/1/download'];

        foreach ($paths as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_users_can_authenticate_using_the_login_screen()
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(RouteServiceProvider::HOME);
    }

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }
}
