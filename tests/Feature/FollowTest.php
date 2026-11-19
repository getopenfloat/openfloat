<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FollowTest extends TestCase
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

    public function test_guests_are_redirected_to_sign_in(): void
    {
        $this->get('/following')->assertRedirect('/login');
        $this->post('/listings/5/follow')->assertRedirect('/login');
    }

    public function test_users_can_follow_and_unfollow_an_auction(): void
    {
        $ada = User::where('email', 'ada@example.com')->firstOrFail();

        $this->actingAs($ada)->from('/market')->post('/listings/5/follow')->assertRedirect('/market');
        $this->assertTrue($ada->followedAuctions()->where('listing.id', 5)->exists());
        $this->get('/following')->assertOk()->assertSee('Unfollow auction');

        $this->post('/listings/5/follow');
        $this->assertFalse($ada->followedAuctions()->where('listing.id', 5)->exists());
        $this->get('/following')->assertOk()->assertSee('You are not following any auctions yet.');
    }

    public function test_following_from_javascript_returns_the_new_state(): void
    {
        $ada = User::where('email', 'ada@example.com')->firstOrFail();

        $this->actingAs($ada)->postJson('/listings/5/follow')
            ->assertOk()
            ->assertJson(['following' => true]);

        $this->actingAs($ada)->postJson('/listings/5/follow')
            ->assertOk()
            ->assertJson(['following' => false]);
    }

    public function test_fixed_price_listings_and_drafts_cannot_be_followed(): void
    {
        $ada = User::where('email', 'ada@example.com')->firstOrFail();

        $this->actingAs($ada)->post('/listings/2/follow')->assertNotFound();
        $this->actingAs($ada)->post('/listings/4/follow')->assertNotFound();
    }
}
