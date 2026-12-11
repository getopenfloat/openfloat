<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\PriceAlert;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Seed data used here: Ada (1) has an unpublished M4A1-S | Printstream draft, listing 4, for 100 credits.
// Bruno (2) has a price alert for any Printstream at 120 or less. Floats and patterns are random on every seed.
class PriceAlertTest extends TestCase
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

    private function user(string $name): User
    {
        return User::where('email', "{$name}@example.com")->firstOrFail();
    }

    private function printstream(): Item
    {
        return Item::where('catalogue_code', 'skin-8e45a15cf7f5')->firstOrFail();
    }

    // The float and pattern seed of Ada's draft (listing 4).
    private function draftInstance(): object
    {
        return DB::selectOne('SELECT i.float_value, i.pattern_seed FROM listing l
            JOIN item_snapshot s ON s.id = l.snapshot_id JOIN item_instance i ON i.id = s.instance_id WHERE l.id = 4');
    }

    private function alertFor(User $user, array $fields = []): PriceAlert
    {
        $this->actingAs($user)->post('/me/price-alerts', ['item_id' => $this->printstream()->id, 'max_price' => 150, ...$fields])
            ->assertRedirect('/me/price-alerts')->assertSessionHasNoErrors();

        return $user->priceAlerts()->latest('id')->firstOrFail();
    }

    private function publishAdasDraft(): void
    {
        DB::select('SELECT publish_listing(1, 4)');
    }

    private function alertNotifications(User $user, int $listing = 4): int
    {
        return $user->events()->where('event.kind', 'price_alert')->where('event.listing_id', $listing)->count();
    }

    public function test_guests_are_redirected_to_sign_in(): void
    {
        $this->get('/me/price-alerts')->assertRedirect('/login');
        $this->get('/me/price-alerts/new')->assertRedirect('/login');
        $this->post('/me/price-alerts', ['item_id' => 1, 'max_price' => 10])->assertRedirect('/login');
        $this->delete('/me/price-alerts/1')->assertRedirect('/login');
    }

    public function test_publishing_a_matching_listing_notifies_the_alert_owner(): void
    {
        $bruno = $this->user('bruno');
        $this->assertSame(0, $this->alertNotifications($bruno));

        $this->publishAdasDraft();

        $this->assertSame(1, $this->alertNotifications($bruno));
        $this->actingAs($bruno)->get('/market')->assertOk()
            ->assertSee('M4A1-S | Printstream is on sale for 100.00 credits, within your price alert.');
    }

    public function test_a_price_cut_notifies_once_the_listing_matches(): void
    {
        $clara = $this->user('clara');
        $this->alertFor($clara, ['max_price' => 80]);

        $this->publishAdasDraft(); // 100 credits: too expensive for Clara.
        $this->assertSame(0, $this->alertNotifications($clara));

        DB::table('listing')->where('id', 4)->update(['price' => 75]);
        $this->assertSame(1, $this->alertNotifications($clara));

        // Cutting the price again does not notify twice.
        DB::table('listing')->where('id', 4)->update(['price' => 70]);
        $this->assertSame(1, $this->alertNotifications($clara));
    }

    public function test_every_filter_must_match(): void
    {
        $draft = $this->draftInstance();
        $clara = $this->user('clara');
        $diego = $this->user('diego');

        // Each of Clara's alerts fails on exactly one filter.
        $this->alertFor($clara, ['max_price' => 99.99]);
        $this->alertFor($clara, ['edition' => 'stattrak']);
        $this->alertFor($clara, ['kind' => 'auction']);
        $this->alertFor($clara, ['min_float' => min(1, $draft->float_value + 0.001)]);
        $this->alertFor($clara, ['max_float' => max(0, $draft->float_value - 0.001)]);
        $this->alertFor($clara, ['pattern_seed' => ($draft->pattern_seed + 1) % 1001]);
        // Diego's alert matches on all of them.
        $this->alertFor($diego, [
            'max_price' => 100,
            'edition' => 'normal',
            'kind' => 'fixed_price',
            'min_float' => max(0, $draft->float_value - 0.001),
            'max_float' => min(1, $draft->float_value + 0.001),
            'pattern_seed' => $draft->pattern_seed,
        ]);

        $this->publishAdasDraft();

        $this->assertSame(0, $this->alertNotifications($clara));
        $this->assertSame(1, $this->alertNotifications($diego));
    }

    public function test_several_matching_alerts_send_one_notification(): void
    {
        $clara = $this->user('clara');
        $this->alertFor($clara);
        $this->alertFor($clara, ['edition' => 'normal']);

        $this->publishAdasDraft();

        $this->assertSame(1, $this->alertNotifications($clara));
    }

    public function test_your_own_listings_never_match(): void
    {
        $ada = $this->user('ada');
        $this->alertFor($ada);

        $this->publishAdasDraft();

        $this->assertSame(0, $this->alertNotifications($ada));
    }

    public function test_blocked_accounts_are_not_notified_and_cannot_create_alerts(): void
    {
        $bruno = $this->user('bruno');
        DB::table('user_account')->where('id', $bruno->id)->update(['state' => 'blocked']);

        $this->publishAdasDraft();
        $this->assertSame(0, $this->alertNotifications($bruno));

        $this->actingAs($bruno->fresh())->get('/me/price-alerts/new')->assertForbidden();
        $this->post('/me/price-alerts', ['item_id' => $this->printstream()->id, 'max_price' => 10])->assertForbidden();
    }

    public function test_the_page_lists_alerts_and_what_is_on_sale_now(): void
    {
        // Clara's Printstream is on sale for 120 credits, inside Bruno's seeded alert.
        $this->actingAs($this->user('bruno'))->get('/me/price-alerts')->assertOk()
            ->assertSee('M4A1-S')->assertSee('Printstream')
            ->assertSee('At most')->assertSee('120.00')
            ->assertSee('1 listing on sale now');
    }

    public function test_alerts_are_saved_with_their_filters(): void
    {
        $alert = $this->alertFor($this->user('clara'), [
            'max_price' => '55.50', 'edition' => 'stattrak', 'kind' => 'auction',
            'min_float' => '0.1', 'max_float' => '0.2', 'pattern_seed' => '661',
        ]);

        $this->assertSame($this->printstream()->id, (int) $alert->item_id);
        $this->assertSame('55.50', $alert->max_price);
        $this->assertSame(['StatTrak™', 'Auction', 'Float 0.1–0.2', 'Pattern 661'], $alert->conditions());
    }

    public function test_invalid_alerts_go_back_to_the_form_with_errors(): void
    {
        $clara = $this->user('clara');
        $item = $this->printstream()->id;
        $form = "/me/price-alerts/new?item={$item}";
        $send = fn (array $fields) => $this->actingAs($clara)
            ->post('/me/price-alerts', ['item_id' => $item, 'max_price' => 10, ...$fields]);

        $send(['max_price' => 0])->assertRedirect($form)->assertSessionHasErrors('max_price');
        $send(['min_float' => 0.5, 'max_float' => 0.2])->assertRedirect($form)
            ->assertSessionHasErrors(['max_float' => 'The highest float must be at least the lowest float.']);
        $send(['edition' => 'genuine'])->assertRedirect($form)
            ->assertSessionHasErrors(['edition' => 'This item does not come in that edition.']);
        $send(['pattern_seed' => 1001])->assertRedirect($form)->assertSessionHasErrors('pattern_seed');
        $this->actingAs($clara)->post('/me/price-alerts', ['item_id' => 999999, 'max_price' => 10])
            ->assertRedirect('/me/price-alerts/new')->assertSessionHasErrors('item_id');

        $this->assertSame(0, $clara->priceAlerts()->count());
    }

    public function test_a_user_can_have_at_most_25_alerts(): void
    {
        $clara = $this->user('clara');
        for ($i = 0; $i < 25; $i++) {
            DB::select('SELECT create_price_alert(?, ?, NULL, NULL, 10, NULL, NULL, NULL)', [$clara->id, $this->printstream()->id]);
        }

        $this->actingAs($clara)->post('/me/price-alerts', ['item_id' => $this->printstream()->id, 'max_price' => 10])
            ->assertSessionHasErrors(['alert' => 'You can have at most 25 price alerts']);
        $this->assertSame(25, $clara->priceAlerts()->count());
    }

    public function test_users_can_delete_only_their_own_alerts(): void
    {
        $bruno = $this->user('bruno');
        $alert = $bruno->priceAlerts()->firstOrFail();

        $this->actingAs($this->user('clara'))->delete("/me/price-alerts/{$alert->id}")->assertNotFound();
        $this->assertNotNull($alert->fresh());

        $this->actingAs($bruno)->delete("/me/price-alerts/{$alert->id}")->assertRedirect('/me/price-alerts');
        $this->assertNull($alert->fresh());
    }

    public function test_closing_an_account_removes_its_alerts(): void
    {
        $bruno = $this->user('bruno');
        DB::select('SELECT close_account(?)', [$bruno->id]);

        $this->assertSame(0, PriceAlert::where('user_id', $bruno->id)->count());
    }

    public function test_the_new_alert_page_searches_the_catalogue_then_shows_the_form(): void
    {
        $item = $this->printstream();
        $this->actingAs($this->user('clara'));

        $this->get('/me/price-alerts/new?query=printstream')->assertOk()
            ->assertSee("/me/price-alerts/new?item={$item->id}", false);
        $this->get("/me/price-alerts/new?item={$item->id}")->assertOk()
            ->assertSee('Save price alert')->assertSee('Lowest float')->assertSee('StatTrak™');
    }

    public function test_the_listing_page_offers_an_alert_to_everyone_but_the_seller(): void
    {
        $this->actingAs($this->user('bruno'))->get('/listings/2')->assertOk()
            ->assertSee("Notify me when it's cheaper", false)->assertSee('id="price-alert"', false);
        $this->actingAs($this->user('ada'))->get('/listings/2')->assertOk()
            ->assertDontSee("Notify me when it's cheaper", false);
    }
}
