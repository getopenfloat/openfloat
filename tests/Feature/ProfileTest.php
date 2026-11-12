<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProfileTest extends TestCase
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

    public function test_guests_can_view_public_information_and_received_ratings(): void
    {
        $ada = User::where('email', 'ada@example.com')->firstOrFail();
        $ada->update(['biography' => 'Collecting since 2020.']);

        $this->get('/profile/'.$ada->id)
            ->assertOk()
            ->assertSee('Ada')
            ->assertSee('Collecting since 2020.')
            ->assertSee('5.0/5')
            ->assertSee('Bruno')
            ->assertSee('Smooth transaction.')
            ->assertDontSee('ada@example.com')
            ->assertDontSee($ada->password_hash)
            ->assertDontSee('Edit profile');

        $this->get('/profile/2')->assertOk()
            ->assertSee('No ratings yet.')
            ->assertDontSee('Smooth transaction.');
    }

    public function test_profile_only_lists_the_sellers_available_public_listings(): void
    {
        $this->get('/profile/1')->assertOk()
            ->assertViewHas('listings', fn ($listings) => $listings->pluck('id')->all() === [3, 1]);

        DB::select('SELECT delete_listing(?, ?)', [1, 3]);
        DB::update("UPDATE listing SET state = 'stopped', ended_at = clock_timestamp(), stop_reason = 'Stopped' WHERE id = 1");

        $this->get('/profile/1')->assertOk()->assertSee('No active listings.');
    }

    public function test_missing_and_invalid_profiles_return_not_found(): void
    {
        $this->get('/profile/999999')->assertNotFound();
        $this->get('/profile/invalid')->assertNotFound();
    }

    public function test_redacted_ratings_keep_the_score_with_a_removed_comment_message(): void
    {
        DB::update('UPDATE seller_rating SET comment = NULL, redacted_at = clock_timestamp() WHERE purchase_id = 1');
        $this->get('/profile/1')->assertOk()->assertSee('5.0/5')
            ->assertSee('Comment removed.')->assertDontSee('Smooth transaction.');
    }

    public function test_closed_accounts_have_an_anonymised_public_profile(): void
    {
        DB::select('SELECT close_account(?)', [1]);
        $this->get('/profile/1')->assertOk()->assertSee('Deleted user')
            ->assertSee('No active listings.')->assertDontSee('ada@example.com');

    }

    public function test_biographies_and_comments_are_escaped_and_listing_links_to_seller(): void
    {
        User::findOrFail(1)->update(['biography' => '<script>alert(1)</script>']);
        $this->get('/profile/1')->assertOk()->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/listings/1')->assertOk()->assertSee(url('/profile/1'), false);
    }

    public function test_listings_and_ratings_have_independent_pagination(): void
    {
        for ($index = 0; $index < 13; $index++) {
            $this->createListing();
        }

        $this->get('/profile/1?ratings_page=2')->assertOk()
            ->assertViewHas('listings', fn ($listings) => $listings->count() === 12 && $listings->total() === 15)
            ->assertSee('ratings_page=2&amp;listings_page=2', false);
        $this->get('/profile/1?listings_page=2')->assertOk()
            ->assertViewHas('listings', fn ($listings) => $listings->count() === 3)
            ->assertSee('Smooth transaction.');

        for ($index = 0; $index < 10; $index++) {
            $listing = $this->createListing();
            $purchase = DB::selectOne('SELECT buy_listing(2, ?, 1) AS id', [$listing])->id;
            DB::insert('INSERT INTO seller_rating (purchase_id, score, comment) VALUES (?, 1, ?)', [$purchase, 'Recent feedback']);
        }

        $this->get('/profile/1?ratings_page=2')->assertOk()
            ->assertViewHas('ratings', fn ($ratings) => $ratings->count() === 1 && $ratings->total() === 11)
            ->assertSee('Smooth transaction.')->assertSee('1.4/5');
    }

    private function createListing(): int
    {
        $instance = DB::selectOne('SELECT create_local_item(1, (SELECT variant_id FROM item_instance WHERE id = 3)) AS id')->id;
        $listing = DB::selectOne("SELECT create_listing_draft(1, ?, 'fixed_price', 'Test listing', 1) AS id", [$instance])->id;
        DB::select('SELECT publish_listing(1, ?)', [$listing]);

        return (int) $listing;
    }
}
