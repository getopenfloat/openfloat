<?php

namespace Tests\Feature;

use App\Models\ItemInstance;
use App\Models\Listing;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ItemHistoryTest extends TestCase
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
        return User::where('email', "$name@example.com")->firstOrFail();
    }

    /** List an item as a fixed-price sale and have the buyer buy it; returns the buyer's copy. */
    private function sell(User $seller, ItemInstance $item, User $buyer, int $price): ItemInstance
    {
        $listing = DB::selectOne(
            "SELECT create_listing_draft(?, ?, 'fixed_price', 'History test', ?) AS id",
            [$seller->id, $item->id, $price],
        )->id;
        DB::select('SELECT publish_listing(?, ?)', [$seller->id, $listing]);
        $purchase = DB::selectOne('SELECT buy_listing(?, ?, ?) AS id', [$buyer->id, $listing, $price])->id;

        return ItemInstance::where('acquired_purchase_id', $purchase)->firstOrFail();
    }

    private function newItem(User $owner): ItemInstance
    {
        $variant = DB::table('item_variant')->join('item', 'item.id', '=', 'item_variant.item_id')
            ->where('item.catalogue_code', 'skin-91a429af4a60')->where('item_variant.edition', 'normal')->value('item_variant.id');

        return ItemInstance::findOrFail(DB::selectOne('SELECT create_local_item(?, ?) AS id', [$owner->id, $variant])->id);
    }

    public function test_a_purchase_links_the_buyers_copy_to_the_sale(): void
    {
        [$ada, $bruno] = [$this->user('ada'), $this->user('bruno')];
        $item = $this->newItem($ada);

        $copy = $this->sell($ada, $item, $bruno, 40);

        $this->assertSame($bruno->id, $copy->user_id);
        $this->assertSame($item->float_value, $copy->float_value);
        $this->assertSame($item->id, $copy->acquiredPurchase->listing->snapshot->instance_id);
        $this->assertNull($item->acquired_purchase_id);
    }

    public function test_trades_follow_every_owner_newest_first(): void
    {
        [$ada, $bruno, $clara, $diego] = [$this->user('ada'), $this->user('bruno'), $this->user('clara'), $this->user('diego')];
        $item = $this->newItem($ada);

        $first = $this->sell($ada, $item, $bruno, 40);
        $second = $this->sell($bruno, $first, $clara, 55);
        $third = $this->sell($clara, $second, $diego, 70);

        $trades = $third->trades();
        $this->assertSame(['70.00', '55.00', '40.00'], $trades->pluck('amount')->all());
        $this->assertSame([$clara->id, $bruno->id, $ada->id], $trades->map(fn ($t) => $t->listing->seller->id)->all());
        $this->assertSame([$diego->id, $clara->id, $bruno->id], $trades->pluck('buyer_id')->all());

        // A sold copy also sees its own sale, but nothing that happened after it.
        $this->assertSame(['55.00', '40.00'], $first->trades()->pluck('amount')->all());
        $this->assertSame(['40.00'], $item->trades()->pluck('amount')->all());
        $this->assertCount(0, $this->newItem($ada)->trades());
    }

    public function test_the_listing_page_shows_the_item_history(): void
    {
        $listing = Listing::where('title', 'Redline with two previous owners')->firstOrFail();

        $this->get(route('listings.show', $listing))->assertOk()
            ->assertSee('Item history (2)')
            ->assertSeeInOrder(['Bruno', 'Clara', '72.00', 'Ada', 'Bruno', '60.00']);
    }

    public function test_an_item_never_sold_has_an_empty_history(): void
    {
        $listing = Listing::where('title', 'Souvenir Redline')->firstOrFail();

        $this->get(route('listings.show', $listing))->assertOk()
            ->assertSee('Item history (0)')
            ->assertSee('Nobody has bought this item on OpenFloat yet.');
    }

    public function test_a_sold_listing_marks_its_own_sale(): void
    {
        $purchase = Purchase::findOrFail(1);

        $this->get(route('listings.show', $purchase->listing))->assertOk()
            ->assertSee('Item history (1)')
            ->assertSee('this listing');
    }

    public function test_closed_accounts_stay_in_the_history_without_their_name(): void
    {
        $bruno = $this->user('bruno');
        DB::select('SELECT close_account(?)', [$bruno->id]);
        $listing = Listing::where('title', 'Redline with two previous owners')->firstOrFail();

        $this->get(route('listings.show', $listing))->assertOk()
            ->assertSee('Item history (2)')
            ->assertSee('Deleted user')
            ->assertDontSee('>Bruno<', false);
    }

    public function test_the_inventory_links_bought_items_to_their_history(): void
    {
        $clara = $this->user('clara');
        $this->get(route('inventory'))->assertRedirect('/login');

        $sold = Listing::where('title', 'Redline, bought from Ada')->firstOrFail();
        $this->actingAs($clara)->get(route('inventory'))->assertOk()
            ->assertSee('Bought from Bruno for')
            ->assertSee(route('listings.show', $sold));
    }
}
