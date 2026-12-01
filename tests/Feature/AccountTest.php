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
        foreach (['/me/trades/bids', '/me/trades/purchases', '/me/trades/sales', '/me/trades/stats', '/me/credit'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->post('/me/credit', ['amount' => 10])->assertRedirect('/login');
        $this->patch('/profile/password')->assertRedirect('/login');
    }

    public function test_every_account_page_loads(): void
    {
        $this->actingAs($this->ada());

        $this->get('/me/trades/bids')->assertOk()->assertSee('Trades')->assertSee('Every auction you bid on');
        $this->get('/me/trades/purchases')->assertOk()->assertSeeInOrder(['Trades', 'Purchases', 'Sales', 'My bids', 'Statistics', 'Items you bought']);
        $this->get('/me/trades/sales')->assertOk()->assertSee('Trades')->assertSee('Items you sold');
        $this->get('/me/trades/stats')->assertOk()->assertSeeInOrder(['As a seller', 'Average rating', 'As a buyer', 'Credit spent']);
        $this->get('/me/credit')->assertOk()->assertSee('Total balance');
        $this->get('/profile')->assertOk()->assertSee('Change password')->assertSee('Current password');
    }

    public function test_trades_only_accept_purchases_or_sales(): void
    {
        $this->actingAs($this->ada());

        $this->get('/me/trades')->assertRedirect('/me/trades/purchases');
        $this->get('/me/trades/other')->assertNotFound();
    }

    public function test_trades_show_the_other_person_in_each_trade(): void
    {
        $purchase = DB::table('purchase')->first();
        $this->assertNotNull($purchase, 'The seed data should contain at least one purchase.');
        $buyer = User::findOrFail($purchase->buyer_id);
        $seller = User::findOrFail(DB::table('listing_owner')->where('listing_id', $purchase->listing_id)->value('seller_id'));

        $this->actingAs($buyer)->get('/me/trades/purchases')->assertOk()->assertSee('Seller:')->assertSee($seller->display_name);
        $this->actingAs($seller)->get('/me/trades/sales')->assertOk()->assertSee('Buyer:')->assertSee($buyer->display_name);
    }

    public function test_top_up_adds_a_credit_movement(): void
    {
        $ada = $this->ada();
        $before = (float) $ada->creditMovements()->sum('amount');

        $this->actingAs($ada)->post('/me/credit', ['amount' => '25.50'])
            ->assertRedirect('/me/credit')
            ->assertSessionHas('success');

        $this->assertEqualsWithDelta($before + 25.5, (float) $ada->creditMovements()->sum('amount'), 0.001);
        $this->assertSame(MovementKind::TopUp, $ada->creditMovements()->latest('id')->first()->kind);
    }

    public function test_top_up_rejects_invalid_amounts(): void
    {
        $ada = $this->ada();
        $count = $ada->creditMovements()->count();

        foreach (['0', '-5', '1.234', 'abc', '10001'] as $amount) {
            $this->actingAs($ada)->from('/me/credit')->post('/me/credit', ['amount' => $amount])
                ->assertRedirect('/me/credit')
                ->assertSessionHasErrors('amount');
        }

        $this->assertSame($count, $ada->creditMovements()->count());
    }

    public function test_password_change_needs_the_current_password(): void
    {
        $ada = $this->ada();

        $this->actingAs($ada)->from('/profile')->patch('/profile/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect('/profile#change-password')->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('openfloat', $ada->fresh()->password_hash));
    }

    public function test_users_can_change_their_password(): void
    {
        $ada = $this->ada();

        $this->actingAs($ada)->patch('/profile/password', [
            'current_password' => 'openfloat',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect('/profile')->assertSessionHas('success');

        $this->assertTrue(Hash::check('new-password-123', $ada->fresh()->password_hash));
    }

    public function test_the_current_password_cannot_be_reused(): void
    {
        $ada = $this->ada();

        $this->actingAs($ada)->from('/profile')->patch('/profile/password', [
            'current_password' => 'openfloat',
            'password' => 'openfloat',
            'password_confirmation' => 'openfloat',
        ])->assertRedirect('/profile#change-password')->assertSessionHasErrors(['password' => "You've used this password before. Please choose a new one."]);
    }

    public function test_an_earlier_password_cannot_be_reused(): void
    {
        $ada = $this->ada();
        $change = fn (string $current, string $new) => $this->actingAs($ada->fresh())->from('/profile')->patch('/profile/password', [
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
