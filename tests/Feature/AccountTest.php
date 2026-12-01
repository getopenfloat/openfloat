<?php

namespace Tests\Feature;

use App\Enums\MovementKind;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    private function ada(): User
    {
        return User::where('email', 'ada@example.com')->firstOrFail();
    }

    public function test_guests_are_redirected_to_sign_in(): void
    {
        foreach (['/account/bids', '/account/sales', '/account/stats', '/account/credit', '/account/password'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->post('/account/credit', ['amount' => 10])->assertRedirect('/login');
        $this->patch('/account/password')->assertRedirect('/login');
    }

    public function test_every_account_page_loads(): void
    {
        $this->actingAs($this->ada());

        $this->get('/account/bids')->assertOk()->assertSee('My bids');
        $this->get('/account/sales')->assertOk()->assertSee('Sales');
        $this->get('/account/stats')->assertOk()->assertSee('As a seller');
        $this->get('/account/credit')->assertOk()->assertSee('Total balance');
        $this->get('/account/password')->assertOk()->assertSee('Current password');
    }

    public function test_top_up_adds_a_credit_movement(): void
    {
        $ada = $this->ada();
        $before = (float) $ada->creditMovements()->sum('amount');

        $this->actingAs($ada)->post('/account/credit', ['amount' => '25.50'])
            ->assertRedirect('/account/credit')
            ->assertSessionHas('success');

        $this->assertEqualsWithDelta($before + 25.5, (float) $ada->creditMovements()->sum('amount'), 0.001);
        $this->assertSame(MovementKind::TopUp, $ada->creditMovements()->latest('id')->first()->kind);
    }

    public function test_top_up_rejects_invalid_amounts(): void
    {
        $ada = $this->ada();
        $count = $ada->creditMovements()->count();

        foreach (['0', '-5', '1.234', 'abc', '10001'] as $amount) {
            $this->actingAs($ada)->from('/account/credit')->post('/account/credit', ['amount' => $amount])
                ->assertRedirect('/account/credit')
                ->assertSessionHasErrors('amount');
        }

        $this->assertSame($count, $ada->creditMovements()->count());
    }

    public function test_password_change_needs_the_current_password(): void
    {
        $ada = $this->ada();

        $this->actingAs($ada)->from('/account/password')->patch('/account/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect('/account/password')->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('openfloat', $ada->fresh()->password_hash));
    }

    public function test_users_can_change_their_password(): void
    {
        $ada = $this->ada();

        $this->actingAs($ada)->patch('/account/password', [
            'current_password' => 'openfloat',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect('/account/password')->assertSessionHas('success');

        $this->assertTrue(Hash::check('new-password-123', $ada->fresh()->password_hash));
    }

    public function test_the_current_password_cannot_be_reused(): void
    {
        $ada = $this->ada();

        $this->actingAs($ada)->from('/account/password')->patch('/account/password', [
            'current_password' => 'openfloat',
            'password' => 'openfloat',
            'password_confirmation' => 'openfloat',
        ])->assertRedirect('/account/password')->assertSessionHasErrors(['password' => "You've used this password before. Please choose a new one."]);
    }

    public function test_an_earlier_password_cannot_be_reused(): void
    {
        $ada = $this->ada();
        $change = fn (string $current, string $new) => $this->actingAs($ada->fresh())->from('/account/password')->patch('/account/password', [
            'current_password' => $current,
            'password' => $new,
            'password_confirmation' => $new,
        ]);

        // openfloat → second-password → third-password, then try to go back to each earlier one.
        $change('openfloat', 'second-password')->assertSessionHas('success');
        $change('second-password', 'third-password')->assertSessionHas('success');
        $this->assertSame(2, DB::table('password_history')->where('user_id', $ada->id)->count());

        $change('third-password', 'openfloat')->assertSessionHasErrors('password');
        $change('third-password', 'second-password')->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('third-password', $ada->fresh()->password_hash));
    }
}
