<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

    public function test_guests_cannot_edit_profiles(): void
    {
        $this->get('/profile')->assertRedirect('/login');
        $this->patch('/profile', ['display_name' => 'Changed'])->assertRedirect('/login');
    }

    public function test_owner_can_save_and_preview_their_profile_without_changing_private_fields(): void
    {
        $ada = User::findOrFail(1);
        $this->actingAs($ada)->get('/profile')->assertOk()
            ->assertSee('Edit profile')->assertSee('Preview')
            ->assertSee('href="'.route('profile.show', $ada).'" data-profile-preview', false);

        $this->patch('/profile', [
            'display_name' => 'Ada Collector',
            'biography' => 'My collection.',
            'id' => 2,
            'email' => 'changed@example.com',
            'state' => 'blocked',
        ])->assertRedirect('/profile/1');

        $ada->refresh();
        $this->assertSame('Ada Collector', $ada->display_name);
        $this->assertSame('ada@example.com', $ada->email);
        $this->assertSame('active', $ada->state->value);
        $this->assertSame('Bruno', User::findOrFail(2)->display_name);
        $this->get('/profile/1')->assertOk()->assertSee('My collection.')->assertSee('Edit profile');
    }

    public function test_save_redirects_to_public_profile_and_optional_fields_can_be_cleared(): void
    {
        $ada = User::findOrFail(1);
        $this->actingAs($ada)->patch('/profile', [
            'display_name' => 'Ada', 'biography' => '',
        ])->assertRedirect('/profile/1');

        $this->assertNull($ada->fresh()->biography);
        $this->assertNull($ada->fresh()->picture);
    }

    public function test_invalid_fields_are_rejected_and_input_is_preserved(): void
    {
        $this->actingAs(User::findOrFail(1))->from('/profile')->patch('/profile', [
            'display_name' => ' ',
            'biography' => str_repeat('a', 2001),
            'picture' => UploadedFile::fake()->create('avatar.svg', 1, 'image/svg+xml'),
        ])->assertRedirect('/profile')->assertSessionHasErrors(['display_name', 'biography', 'picture'])
            ->assertSessionHasInput('biography', str_repeat('a', 2001));

        $this->assertSame('Ada', User::findOrFail(1)->display_name);
    }

    public function test_redacted_ratings_keep_the_score_with_a_removed_comment_message(): void
    {
        DB::update('UPDATE seller_rating SET comment = NULL, redacted_at = clock_timestamp() WHERE purchase_id = 1');
        $this->get('/profile/1')->assertOk()->assertSee('5.0/5')
            ->assertSee('Comment removed.')->assertDontSee('Smooth transaction.');
    }

    public function test_closed_accounts_have_an_anonymised_public_profile_and_cannot_edit(): void
    {
        DB::select('SELECT close_account(?)', [1]);
        $this->get('/profile/1')->assertOk()->assertSee('Deleted user')
            ->assertSee('No active listings.')->assertDontSee('ada@example.com');

        $this->actingAs(User::findOrFail(1))->get('/profile')->assertForbidden();
        $this->patch('/profile', ['display_name' => 'Restored'])->assertForbidden();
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

    public function test_profile_picture_can_be_uploaded_replaced_and_kept_when_no_file_is_selected(): void
    {
        Storage::fake('public');
        $ada = User::findOrFail(1);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aX1kAAAAASUVORK5CYII=');

        $this->actingAs($ada)->post('/profile', [
            '_method' => 'PATCH',
            'display_name' => 'Ada',
            'picture' => UploadedFile::fake()->createWithContent('avatar.png', $png),
        ])->assertRedirect('/profile/1')->assertSessionHasNoErrors();

        $picture = $ada->fresh()->picture;
        $path = substr($picture, strlen('/storage/'));
        Storage::disk('public')->assertExists($path);
        $this->get('/profile/1')->assertOk()->assertSee('src="'.$picture.'"', false);

        $this->patch('/profile', ['display_name' => 'Ada Updated'])->assertSessionHasNoErrors();
        $this->assertSame($picture, $ada->fresh()->picture);
        Storage::disk('public')->assertExists($path);

        $this->patch('/profile', [
            'display_name' => 'Ada',
            'picture' => UploadedFile::fake()->createWithContent('replacement.png', $png),
        ])->assertSessionHasNoErrors();
        $this->assertNotSame($picture, $ada->fresh()->picture);
        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertExists(substr($ada->fresh()->picture, strlen('/storage/')));
    }

    public function test_invalid_and_oversized_picture_uploads_do_not_change_the_saved_profile(): void
    {
        Storage::fake('public');
        $ada = User::findOrFail(1);
        $ada->update(['picture' => '/storage/profile-pictures/1/existing.png']);

        foreach ([
            'https://example.com/avatar.png',
            UploadedFile::fake()->create('avatar.png', 1, 'text/plain'),
            UploadedFile::fake()->create('avatar.png', 2049, 'image/png'),
        ] as $picture) {
            $this->actingAs($ada)->from('/profile')->patch('/profile', [
                'display_name' => 'Changed',
                'picture' => $picture,
            ])->assertRedirect('/profile')->assertSessionHasErrors('picture');
        }

        $this->assertSame('Ada', $ada->fresh()->display_name);
        $this->assertSame('/storage/profile-pictures/1/existing.png', $ada->fresh()->picture);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_notification_popup_only_shows_the_viewers_latest_notifications(): void
    {
        for ($index = 0; $index < 10; $index++) {
            $event = DB::selectOne("INSERT INTO event (reference, kind, summary) VALUES (?, 'new_bid', ?) RETURNING id", [
                'header-test-'.$index, 'Private notice '.$index,
            ])->id;
            DB::insert('INSERT INTO notification (recipient_id, event_id) VALUES (1, ?)', [$event]);
        }

        $unreadCount = User::findOrFail(1)->notifications()->whereNull('read_at')->count();
        $this->actingAs(User::findOrFail(1))->get('/profile/2')->assertOk()
            ->assertSee('Private notice 9')->assertSee('Private notice 2')
            ->assertDontSee('Private notice 1')->assertDontSee('Private notice 0');
        $this->assertSame($unreadCount, User::findOrFail(1)->notifications()->whereNull('read_at')->count());

        $this->actingAs(User::findOrFail(2))->get('/profile/1')->assertOk()->assertDontSee('Private notice');
    }

    public function test_notification_popup_has_an_empty_state_and_is_hidden_from_guests(): void
    {
        $this->actingAs(User::findOrFail(4))->get('/profile/1')->assertOk()->assertSee('No notifications yet.');
        auth()->logout();
        $this->get('/profile/1')->assertOk()->assertDontSee('data-dropdown', false);
    }

    private function createListing(): int
    {
        $instance = DB::selectOne('SELECT create_local_item(1, (SELECT variant_id FROM item_instance WHERE id = 3)) AS id')->id;
        $listing = DB::selectOne("SELECT create_listing_draft(1, ?, 'fixed_price', 'Test listing', 1) AS id", [$instance])->id;
        DB::select('SELECT publish_listing(1, ?)', [$listing]);

        return (int) $listing;
    }
}
