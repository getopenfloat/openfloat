<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\User;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    private const FRAGMENT_HEADERS = [
        'Accept' => 'text/html',
        'X-Requested-With' => 'XMLHttpRequest',
    ];

    public function test_a_normal_request_renders_the_full_users_page(): void
    {
        $this->withoutVite();
        $this->signInAsAdministrator();

        $this->get('/admin/users?query=ada%40example.com')
            ->assertOk()
            ->assertViewIs('admin.users')
            ->assertSee('data-users-filters', false)
            ->assertSee('data-users-results', false)
            ->assertSee('ada@example.com')
            ->assertDontSee('bruno@example.com');
    }

    public function test_an_ajax_request_renders_only_the_filtered_table(): void
    {
        $this->signInAsAdministrator();

        $this->get('/admin/users?query=ada%40example.com', self::FRAGMENT_HEADERS)
            ->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
            ->assertViewIs('partials.admin-users-table')
            ->assertSee('data-table-pagination', false)
            ->assertSee('ada@example.com')
            ->assertDontSee('bruno@example.com')
            ->assertDontSee('data-users-filters', false);
    }

    public function test_invalid_dates_return_a_validation_message_for_each_request_type(): void
    {
        $this->signInAsAdministrator();
        $url = '/admin/users?created_from=2026-11-22&created_to=2026-11-21';

        $this->get($url)
            ->assertRedirect(route('admin.users'))
            ->assertSessionHasErrors('created_to');

        $this->get($url, self::FRAGMENT_HEADERS)
            ->assertUnprocessable()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSeeText('The end date field must be a date after or equal to start date.');
    }

    public function test_the_ajax_fragment_requires_an_administrator(): void
    {
        $this->get('/admin/users', self::FRAGMENT_HEADERS)
            ->assertRedirect(route('admin.login'));

        $this->actingAs(User::where('email', 'ada@example.com')->firstOrFail(), 'web')
            ->get('/admin/users', self::FRAGMENT_HEADERS)
            ->assertRedirect(route('admin.login'));
    }

    private function signInAsAdministrator(): void
    {
        $this->actingAs(Administrator::where('email', 'moderator@example.com')->firstOrFail(), 'admin');
    }
}
