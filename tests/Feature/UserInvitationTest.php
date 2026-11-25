<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UserInvitationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        DB::beginTransaction();
        Mail::fake();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    public function test_only_admins_can_invite_and_duplicate_addresses_are_rejected(): void
    {
        $input = ['display_name' => 'Ada', 'email' => ' ADA@EXAMPLE.COM '];
        $this->get('/admin/users/create')->assertRedirect(route('admin.login'));
        $this->actingAs(User::firstOrFail())->post('/admin/users', $input)->assertRedirect(route('admin.login'));

        $this->actingAs(Administrator::firstOrFail(), 'admin');
        $this->get('/admin/users/create')->assertOk()->assertSeeText('Create user');
        $this->post('/admin/users', $input)->assertUnprocessable()->assertSeeText('already been taken', false);
        Mail::assertNothingSent();
    }

    public function test_invited_user_can_set_password_once_and_sign_in(): void
    {
        config(['services.resend.key' => null, 'app.url' => 'https://openfloat.example']);
        $admin = Administrator::firstOrFail();
        $email = 'invite@example.com';
        $response = $this->actingAs($admin, 'admin')->post('/admin/users', [
            'display_name' => 'Invitee', 'email' => strtoupper($email),
        ]);
        $user = User::where('email', $email)->firstOrFail();
        $linkPage = route('admin.users.setup-link', $user);
        $response->assertRedirect($linkPage);
        $this->assertStringNotContainsString('/password/setup/', $response->headers->get('Location'));

        $linkResponse = $this->get($linkPage)->assertOk()->assertViewIs('admin.user-setup-link');
        $setupUrl = $linkResponse->viewData('setupUrl');
        $linkResponse->assertSeeText($email)->assertSee($setupUrl);
        $this->assertTrue($linkResponse->headers->hasCacheControlDirective('no-store'));
        $this->assertStringStartsWith('https://openfloat.example/password/setup/', $setupUrl);
        $this->get($linkPage)->assertRedirect(route('admin.users.show', $user));
        Mail::assertNothingSent();

        $this->assertTrue($user->isActive());
        $this->assertDatabaseHas('moderation_action', ['kind' => 'create_user', 'administrator_id' => $admin->id, 'user_id' => $user->id]);
        $this->assertSame(hash('sha256', basename($setupUrl)), $user->reset_token_hash);

        Auth::guard('admin')->logout();
        Auth::shouldUse('web');
        $this->get($linkPage)->assertRedirect(route('admin.login'));
        $this->get($setupUrl)->assertOk()->assertSee('aria-label="Show password"', false)
            ->assertSee('aria-controls="password"', false)->assertSee('name="confirm_password"', false);
        $password = 'a new password';
        $this->post($setupUrl, ['password' => $password, 'confirm_password' => 'wrong'])
            ->assertUnprocessable()->assertSeeText('match', false);
        $input = ['password' => $password, 'confirm_password' => $password];
        $this->postJson($setupUrl, $input)->assertOk()->assertSeeText('Your password is set');
        $this->assertNull($user->refresh()->reset_token_hash);
        $this->assertNull($user->reset_expires_at);
        $this->assertTrue(Hash::check($password, $user->password_hash));
        $this->get($setupUrl)->assertBadRequest();
        $this->post($setupUrl, $input)->assertBadRequest();
        $this->post('/login', ['email' => $email, 'password' => $password])->assertRedirect(route('profile.show', $user));
        $this->assertAuthenticatedAs($user);
    }

    public function test_expired_and_closed_account_links_are_rejected(): void
    {
        $response = $this->actingAs(Administrator::firstOrFail(), 'admin')->post('/admin/users', [
            'display_name' => 'Invitee', 'email' => 'expired@example.com',
        ]);
        $url = $this->get($response->headers->get('Location'))->assertOk()->viewData('setupUrl');
        $user = User::where('email', 'expired@example.com')->firstOrFail();
        $originalHash = $user->password_hash;
        User::whereKey($user->id)->update(['reset_expires_at' => DB::raw('created_at')]);
        $this->get($url)->assertBadRequest();
        $this->post($url, ['password' => 'another password', 'confirm_password' => 'another password'])->assertBadRequest();
        $this->assertSame($originalHash, $user->refresh()->password_hash);

        $user->forceFill(['reset_expires_at' => now()->addHour()])->save();
        $this->get($url)->assertOk();
        DB::select('select close_account(?)', [$user->id]);
        $this->get($url)->assertBadRequest();
        $this->post($url)->assertBadRequest();
    }
}
