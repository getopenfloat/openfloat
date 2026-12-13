<?php

namespace Tests\Feature;

use App\Enums\AccountState;
use App\Models\Administrator;
use App\Models\User;
use Illuminate\Support\Facades\DB;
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
            ->assertSee('data-admin-filters', false)
            ->assertSee('data-admin-results', false)
            ->assertSee('ada@example.com')
            ->assertDontSee('bruno@example.com');
    }

    public function test_an_ajax_request_renders_only_the_filtered_table(): void
    {
        $this->signInAsAdministrator();

        $this->get('/admin/users?query=ada%40example.com', self::FRAGMENT_HEADERS)
            ->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
            ->assertViewIs('admin.partials.users-table')
            ->assertSee('data-table-pagination', false)
            ->assertSee('ada@example.com')
            ->assertDontSee('bruno@example.com')
            ->assertDontSee('data-admin-filters', false);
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

    public function test_inspect_shows_the_selected_users_current_inventory_and_return_link(): void
    {
        $this->withoutVite();
        $this->signInAsAdministrator();

        $filters = ['query' => 'Ada', 'state' => 'active'];
        $inspectUrl = route('admin.users.show', ['user' => 1, ...$filters]);

        $this->get(route('admin.users', $filters), self::FRAGMENT_HEADERS)
            ->assertSee($inspectUrl);

        $response = $this->get($inspectUrl)
            ->assertOk()
            ->assertSee(route('admin.users', $filters))
            ->assertSeeTextInOrder(['Ada', '#1', 'Active', 'Inventory']);

        $lastPage = $response->viewData('instances')->lastPage();
        $instanceIds = [];
        $inventoryHtml = '';
        for ($page = 1; $page <= $lastPage; $page++) {
            $response = $page === 1 ? $response : $this->get($inspectUrl.'&inventory_page='.$page)->assertOk();
            array_push($instanceIds, ...$response->viewData('instances')->getCollection()->modelKeys());
            $inventoryHtml .= $response->getContent();
        }
        $this->assertContains(1, $instanceIds);
        $this->assertNotContains(2, $instanceIds);
        $this->assertNotContains(5, $instanceIds);
        $this->assertStringContainsString('Starting bid 45.00', $inventoryHtml);
        $this->assertStringContainsString('Draft', $inventoryHtml);

        $this->get($inspectUrl.'&inventory_page='.($lastPage + 1))->assertNotFound();
        $this->get('/admin/users/999999')->assertNotFound();
    }

    public function test_only_an_administrator_can_inspect_an_inventory(): void
    {
        $this->get('/admin/users/1')->assertRedirect(route('admin.login'));

        $this->actingAs(User::findOrFail(1), 'web')
            ->get('/admin/users/1')
            ->assertRedirect(route('admin.login'));

        $this->get('/admin/users/1/edit')->assertRedirect(route('admin.login'));
        $this->get('/admin/users/1/edit', self::FRAGMENT_HEADERS)->assertRedirect(route('admin.login'));
        $this->patchJson('/admin/users/1', ['display_name' => 'New name', 'reason' => 'Test'])
            ->assertUnauthorized();
    }

    public function test_admin_can_edit_the_display_name_and_record_a_reason(): void
    {
        $this->withoutVite();
        $this->signInAsAdministrator();
        $params = ['user' => 1, 'page' => 2];
        $updateUrl = route('admin.users.update', $params);
        $inspectUrl = route('admin.users.show', $params);

        DB::beginTransaction();
        try {
            $this->get($inspectUrl)
                ->assertSee(route('admin.users.edit', $params))
                ->assertDontSee('data-admin-edit-form', false);

            $editUrl = route('admin.users.edit', $params);
            $this->get($editUrl)
                ->assertOk()
                ->assertViewIs('admin.inspect-user')
                ->assertSee('data-admin-edit-form', false)
                ->assertSeeText('ada@example.com')
                ->assertDontSee('name="email"', false);

            $this->get($editUrl, self::FRAGMENT_HEADERS)
                ->assertOk()
                ->assertViewIs('admin.partials.user-edit-form')
                ->assertSee($updateUrl)
                ->assertDontSee('name="email"', false)
                ->assertSee('name="_method" value="PATCH"', false)
                ->assertDontSee('data-admin-edit-panel', false);

            $this->post($updateUrl, ['_method' => 'PATCH', 'display_name' => 'Ada Updated', 'reason' => 'Corrected name'])
                ->assertRedirect($inspectUrl)
                ->assertSessionHas('success');

            $this->get($inspectUrl)->assertSeeText('Ada Updated')->assertSeeText('Account updated.');

            $this->assertDatabaseHas('user_account', [
                'id' => 1,
                'display_name' => 'Ada Updated',
                'email' => 'ada@example.com',
            ]);

            $this->assertDatabaseHas('moderation_action', [
                'administrator_id' => auth('admin')->id(),
                'user_id' => 1,
                'kind' => 'edit_user',
                'reason' => 'Corrected name',
            ]);
        } finally {
            DB::rollBack();
        }
    }

    public function test_admin_cannot_change_email_through_form_or_json_edits(): void
    {
        $this->signInAsAdministrator();
        $url = route('admin.users.update', 1);
        $data = ['email' => 'changed@example.com', 'reason' => 'Change address'];

        DB::beginTransaction();
        try {
            $this->post($url, ['_method' => 'PATCH', ...$data])
                ->assertRedirect(route('admin.users.edit', 1))
                ->assertSessionHasErrors(['display_name', 'email']);

            $this->patchJson($url, ['display_name' => 'Changed', ...$data])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('email');

            $this->assertDatabaseHas('user_account', ['id' => 1, 'display_name' => 'Ada', 'email' => 'ada@example.com']);
            $this->assertDatabaseMissing('moderation_action', ['user_id' => 1, 'kind' => 'edit_user']);
        } finally {
            DB::rollBack();
        }
    }

    public function test_invalid_edits_are_rejected_in_both_form_modes(): void
    {
        $this->withoutVite();
        $this->signInAsAdministrator();
        $params = ['user' => 1, 'query' => 'Ada'];
        $url = route('admin.users.update', $params);
        $editUrl = route('admin.users.edit', $params);

        $this->post($url, ['_method' => 'PATCH', 'display_name' => 'Ada Updated'])
            ->assertRedirect($editUrl)
            ->assertSessionHasErrors('reason')
            ->assertSessionHasInput('display_name', 'Ada Updated');

        $this->get($editUrl)
            ->assertSee('value="Ada Updated"', false)
            ->assertSeeText('ada@example.com')
            ->assertSee('id="reason-error"', false);

        $this->patchJson($url, ['reason' => 'No fields supplied'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('display_name')
            ->assertJsonMissingValidationErrors('email');
    }

    public function test_closed_accounts_cannot_be_edited(): void
    {
        $this->withoutVite();
        $this->signInAsAdministrator();

        DB::beginTransaction();
        try {
            DB::select('select close_account(?)', [1]);
            $this->get(route('admin.users.show', 1))->assertOk()->assertDontSee(route('admin.users.edit', 1));
            $this->get(route('admin.users.edit', 1))->assertRedirect(route('admin.users.show', 1));
            $this->get(route('admin.users.edit', 1), self::FRAGMENT_HEADERS)->assertRedirect(route('admin.users.show', 1));
            $this->patchJson(route('admin.users.update', 1), ['display_name' => 'Ada', 'reason' => 'Restore name'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('account');
            $this->assertSame(AccountState::Closed, User::findOrFail(1)->state);
            $this->assertDatabaseMissing('moderation_action', ['user_id' => 1, 'kind' => 'edit_user']);
        } finally {
            DB::rollBack();
        }
    }

    public function test_documented_account_state_routes_apply_moderation_rules(): void
    {
        $this->withoutVite();
        $this->signInAsAdministrator();
        $inspectUrl = route('admin.users.show', 1);

        DB::beginTransaction();
        try {
            $this->get(route('admin.users.edit', 1))
                ->assertSee(route('admin.users.block', 1))
                ->assertSee(route('admin.users.close', 1))
                ->assertSeeText('Delete user')
                ->assertSee('id="delete-user-dialog"', false)
                ->assertSeeText('Confirm deletion')
                ->assertDontSee('name="confirm_close"', false)
                ->assertDontSee('name="target_state"', false);

            $this->patchJson(route('admin.users.update', 1), ['target_state' => 'closed', 'reason' => 'Wrong endpoint'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('display_name')
                ->assertJsonMissingValidationErrors('email');
            $this->assertDatabaseHas('user_account', ['id' => 1, 'state' => 'active']);

            $this->postJson(route('admin.users.block', 1), ['reason' => ' '])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('reason');

            foreach (['block' => ['blocked', 'block_user'], 'unblock' => ['active', 'unblock_user']] as $route => [$state, $action]) {
                $this->post(route('admin.users.'.$route, 1), ['reason' => 'Moderation review', 'display_name' => 'Ignored'])
                    ->assertRedirect($inspectUrl);
                $this->assertDatabaseHas('user_account', ['id' => 1, 'state' => $state, 'display_name' => 'Ada']);
                $this->assertDatabaseHas('moderation_action', ['user_id' => 1, 'kind' => $action, 'reason' => 'Moderation review']);
                if ($state === 'blocked') {
                    $this->get(route('admin.users.edit', 1))->assertSee(route('admin.users.unblock', 1));
                }
            }
            $this->assertDatabaseHas('listing', ['id' => 1, 'state' => 'stopped']);

            $this->post(route('admin.users.close', 1), ['reason' => 'Confirmed closure'])
                ->assertRedirect(route('admin.users'));
            $this->assertDatabaseHas('user_account', ['id' => 1, 'state' => 'closed', 'email' => null]);
            $this->assertDatabaseHas('moderation_action', ['user_id' => 1, 'kind' => 'close_user', 'reason' => 'Confirmed closure']);

            $this->postJson(route('admin.users.unblock', 1), ['reason' => 'Attempt to reopen'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('account');
        } finally {
            DB::rollBack();
        }
    }

    private function signInAsAdministrator(): void
    {
        $this->actingAs(Administrator::where('email', 'moderator@example.com')->firstOrFail(), 'admin');
    }
}
