<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\User;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_the_administrator_login_page_has_its_own_form(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertViewIs('auth.admin-login')
            ->assertSee('action="'.route('admin.login').'"', false)
            ->assertSee('Administrator sign-in')
            ->assertDontSee("I don't have an account", false);
    }

    public function test_an_administrator_can_sign_in_without_authenticating_as_a_user(): void
    {
        $this->post('/admin/login', [
            'email' => ' Moderator@Example.COM ',
            'password' => 'openfloat',
        ])->assertRedirect('/admin/home');

        $this->assertAuthenticatedAs(
            Administrator::where('email', 'moderator@example.com')->first(),
            'admin',
        );
        $this->assertGuest('web');
        $this->get('/admin/home')->assertOk()->assertViewIs('admin.home');
    }

    public function test_invalid_administrator_credentials_are_rejected(): void
    {
        $this->from('/admin/login')->post('/admin/login', [
            'email' => 'moderator@example.com',
            'password' => 'wrong-password',
        ])->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email')
            ->assertSessionHasInput('email', 'moderator@example.com')
            ->assertSessionMissing('_old_input.password');

        $this->assertGuest('admin');
        $this->assertGuest('web');
    }

    public function test_administrator_login_requires_valid_input(): void
    {
        $this->from('/admin/login')->post('/admin/login', [
            'email' => 'invalid-email',
        ])->assertRedirect('/admin/login')
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest('admin');
    }

    public function test_a_regular_user_cannot_sign_in_through_the_administrator_login(): void
    {
        $this->post('/admin/login', [
            'email' => 'ada@example.com',
            'password' => 'openfloat',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_a_guest_is_redirected_to_the_administrator_login(): void
    {
        $this->get('/admin/home')->assertRedirect('/admin/login');
    }

    public function test_a_signed_in_user_cannot_access_the_administrator_home(): void
    {
        $this->actingAs(User::where('email', 'ada@example.com')->first(), 'web')
            ->get('/admin/home')
            ->assertRedirect('/admin/login');
    }

    public function test_an_authenticated_administrator_is_redirected_from_the_login_page(): void
    {
        $this->actingAs(Administrator::where('email', 'moderator@example.com')->first(), 'admin')
            ->get('/admin/login')
            ->assertRedirect('/admin/home');
    }

    public function test_administrator_credentials_cannot_sign_in_through_the_regular_login(): void
    {
        $this->post('/login', [
            'email' => 'moderator@example.com',
            'password' => 'openfloat',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('web');
        $this->assertGuest('admin');
    }

    public function test_the_administrator_home_uses_the_administrator_logout_route(): void
    {
        $this->actingAs(Administrator::where('email', 'moderator@example.com')->first(), 'admin')
            ->get('/admin/home')
            ->assertOk()
            ->assertSee('action="'.route('admin.logout').'"', false)
            ->assertDontSee('action="'.route('logout').'"', false);
    }

    public function test_an_administrator_can_log_out_and_cannot_revisit_the_home_page(): void
    {
        $this->post('/admin/login', [
            'email' => 'moderator@example.com',
            'password' => 'openfloat',
        ])->assertRedirect('/admin/home');

        $session = $this->app['session.store'];
        $sessionId = $session->getId();
        $csrfToken = $session->token();

        $this->withSession(['private_value' => 'must be cleared'])
            ->post('/admin/logout')
            ->assertRedirect('/admin/login')
            ->assertSessionMissing('private_value');

        $this->assertGuest('admin');
        $this->assertNotSame($sessionId, $session->getId());
        $this->assertNotSame($csrfToken, $session->token());
        $this->get('/admin/home')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
    }

    public function test_a_regular_user_cannot_use_the_administrator_logout(): void
    {
        $user = User::where('email', 'ada@example.com')->first();

        $this->actingAs($user, 'web')
            ->post('/admin/logout')
            ->assertRedirect('/admin/login');

        $this->assertAuthenticatedAs($user, 'web');
    }
}
