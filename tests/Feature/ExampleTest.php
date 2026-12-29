<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk()->assertSee(route('login'))->assertSee(route('register'))
            ->assertSee('puppy-and-kitten.png')->assertSee('paw-and-shine-mark.png')
            ->assertDontSee('hero-sparkle', false)
            ->assertDontSee('Log out')->assertDontSee('aria-label="Admin navigation"', false);
        $this->get(route('about'))->assertOk()->assertSee('puppy-and-kitten.png');
        foreach (['login', 'register'] as $page) {
            $this->get(route($page))->assertOk()
                ->assertSee('auth-shell')->assertDontSee('puppy-and-kitten.png');
        }
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_a_signed_in_admin_can_return_to_the_public_site_and_sign_out(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)->get(route('home'))->assertOk()
            ->assertSee('Admin dashboard')->assertSee('Log out')
            ->assertDontSee('aria-label="Admin navigation"', false);
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->get(route('home'))->assertOk()->assertSee('Register')->assertDontSee('Log out');
    }

    public function test_visitors_can_open_the_footer_policy_pages(): void
    {
        $this->get(route('privacy'))->assertOk()->assertSee('Privacy Policy')->assertSee(route('cookies'));
        $this->get(route('cookies'))->assertOk()->assertSee('Cookie Policy')->assertSee('XSRF-TOKEN');
    }
}
