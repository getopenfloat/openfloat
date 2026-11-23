<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminListingsTest extends TestCase
{
    public function test_listing_moderation_requires_an_administrator(): void
    {
        $this->get('/admin/listings')->assertRedirect(route('admin.login'));
        $this->actingAs(User::findOrFail(1))->get('/admin/listings/1')->assertRedirect(route('admin.login'));
        $this->post('/admin/listings/1/stop', ['reason' => 'Test'])->assertRedirect(route('admin.login'));
        $this->post('/admin/listings/1/redact', ['reason' => 'Test'])->assertRedirect(route('admin.login'));
    }

    public function test_filters_match_listing_type_deadline_and_market_availability(): void
    {
        $this->withoutVite();
        $this->actingAs(Administrator::firstOrFail(), 'admin');
        $this->get('/admin/listings')->assertOk()->assertDontSee('name="min_price"', false)->assertDontSee('name="max_price"', false)
            ->assertSee('page=2')->assertSee('table-fixed');
        $filters = ['query' => 'Redline with Crown', 'kind' => 'auction', 'ends_in' => '10080', 'market' => 'on'];
        $fragment = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html'];
        $this->get(route('admin.listings', $filters), $fragment)->assertOk()
            ->assertViewIs('partials.admin-listings-table')->assertSee(route('admin.listings.stop', 1))
            ->assertSee(route('listings.show', 1))
            ->assertSee(route('admin.listings.show', 1))
            ->assertSee('Redline with Crown')
            ->assertSeeText('50.00')
            ->assertDontSeeText('45.00');
        foreach (['ends_in' => '30', 'market' => 'off', 'kind' => 'fixed_price'] as $field => $value) {
            $criteria = array_replace($filters, [$field => $value]);
            $this->get(route('admin.listings', $criteria), $fragment)->assertOk()->assertSeeText('No listings found.');
        }
        $this->get('/admin/listings?ends_in=25', $fragment)->assertUnprocessable();
    }

    public function test_admin_can_inspect_an_unpublished_listing(): void
    {
        $this->withoutVite();
        $this->actingAs(Administrator::firstOrFail(), 'admin');
        $this->get('/admin/listings?query=Printstream+draft')->assertOk()->assertSeeText('Printstream draft')
            ->assertSeeText('100.00')->assertDontSee('href="'.route('listings.show', 4).'"', false);
        $this->get('/admin/listings/4')->assertOk()->assertSeeText('Printstream draft')->assertSeeText('Moderation history');
        $this->get('/listings/4')->assertNotFound();
    }

    public function test_deleted_records_keep_an_admin_detail_page_and_disable_the_public_action(): void
    {
        $this->withoutVite();
        $this->actingAs(Administrator::firstOrFail(), 'admin');
        DB::beginTransaction();
        try {
            DB::select('select delete_listing(1, 4)');
            $this->get('/admin/listings?query=Printstream+draft')->assertOk()
                ->assertDontSee('name="deleted"', false)
                ->assertSeeText('Deleted')->assertSeeText('Printstream draft')
                ->assertDontSee('href="'.route('listings.show', 4).'"', false)
                ->assertDontSee(route('admin.listings.stop', 4));
            $this->get('/admin/listings/4')->assertOk()->assertSeeText('Deleted');
        } finally {
            DB::rollBack();
        }
    }

    public function test_stop_preserves_bids_releases_credit_and_records_one_decision(): void
    {
        $this->withoutVite();
        $this->actingAs(Administrator::firstOrFail(), 'admin');
        DB::beginTransaction();
        try {
            $url = '/admin/listings/1/stop?market=on';
            $this->post($url, ['reason' => ' '])->assertUnprocessable();
            $this->assertDatabaseHas('credit_reservation', ['listing_id' => 1, 'amount' => 50]);
            $this->post($url, ['reason' => 'Misleading description'])->assertRedirect(route('admin.listings.show', ['listing' => 1, 'market' => 'on']));
            $this->assertDatabaseMissing('credit_reservation', ['listing_id' => 1]);
            $this->assertDatabaseHas('listing', ['id' => 1, 'state' => 'stopped', 'stop_reason' => 'Misleading description', 'deleted_at' => null]);
            $this->assertDatabaseHas('bid', ['listing_id' => 1, 'amount' => 50]);
            $this->get('/admin/listings/1')->assertOk()->assertSeeText('Misleading description');
            $this->post($url, ['reason' => 'Repeated'])->assertUnprocessable();
            $this->assertSame(1, Listing::findOrFail(1)->moderationActions()->where('kind', 'stop_listing')->count());
            $this->post('/admin/listings/2/stop', ['reason' => 'Already purchased'])->assertUnprocessable();
            $this->assertDatabaseHas('listing', ['id' => 2, 'state' => 'ended']);
        } finally {
            DB::rollBack();
        }
    }

    public function test_admin_can_redact_a_description_without_changing_the_auction(): void
    {
        $this->withoutVite();
        $this->actingAs(Administrator::firstOrFail(), 'admin');
        $params = ['listing' => 1, 'market' => 'on'];
        $showUrl = route('admin.listings.show', $params);
        $redactUrl = route('admin.listings.redact', $params);
        $this->get($showUrl)->assertOk()->assertSee($redactUrl)->assertDontSee('data-admin-edit-link', false);
        $this->get('/admin/listings/1/edit')->assertNotFound();
        $this->patch($showUrl, ['title' => 'Replacement title'])->assertStatus(405);

        DB::beginTransaction();
        try {
            $before = Listing::findOrFail(1);
            $this->post($redactUrl, ['reason' => ' '])->assertUnprocessable()->assertSeeText('Enter a moderation reason.');
            $this->post($redactUrl, [
                'reason' => 'Inappropriate description',
                'title' => 'Replacement title',
                'description' => 'Replacement description',
            ])->assertRedirect($showUrl);

            $listing = $before->fresh();
            $this->assertSame('', $listing->description);
            $this->assertNotNull($listing->redacted_at);
            $this->assertSame(
                $before->getRawOriginal(),
                array_replace($listing->getRawOriginal(), $before->only(['description', 'redacted_at'])),
            );
            $this->assertDatabaseHas('credit_reservation', ['listing_id' => 1, 'amount' => 50]);
            $this->get($showUrl)->assertOk()->assertSeeText('Inappropriate description')->assertDontSee($redactUrl);
            $this->post($redactUrl, ['reason' => 'Repeated'])->assertUnprocessable();
            $this->assertSame(1, $listing->moderationActions()->where('kind', 'redact_listing')->count());
        } finally {
            DB::rollBack();
        }
    }
}
