<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationTest extends TestCase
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
        $this->post('/notifications/read')->assertRedirect('/login');
        $this->post('/notifications/snooze', ['hours' => 1])->assertRedirect('/login');
    }

    public function test_opening_the_panel_marks_notifications_as_read(): void
    {
        $bruno = User::where('email', 'bruno@example.com')->firstOrFail();
        $this->assertTrue($bruno->notifications()->whereNull('read_at')->exists());

        $this->actingAs($bruno)->post('/notifications/read')->assertNoContent();

        $this->assertFalse($bruno->notifications()->whereNull('read_at')->exists());
    }

    public function test_notifications_are_shown_as_sentences(): void
    {
        $bruno = User::where('email', 'bruno@example.com')->firstOrFail();

        $this->actingAs($bruno)->get('/market')->assertOk()
            ->assertDontSee('new_bid')
            ->assertDontSee('Sale completed');
    }

    public function test_users_can_snooze_and_resume_notifications(): void
    {
        $ada = User::where('email', 'ada@example.com')->firstOrFail();

        $this->actingAs($ada)->from('/market')->post('/notifications/snooze', ['hours' => 8])->assertRedirect('/market');
        $this->assertTrue($ada->notificationSettings()->first()->snoozed_until->isFuture());
        $this->get('/market')->assertSee('Snoozed until');

        $this->post('/notifications/snooze', ['hours' => 0]);
        $this->assertNull($ada->notificationSettings()->first()->snoozed_until);
        $this->get('/market')->assertSee('Snooze for');
    }

    public function test_users_can_turn_notifications_off_until_they_resume_them(): void
    {
        $ada = User::where('email', 'ada@example.com')->firstOrFail();

        $this->actingAs($ada)->post('/notifications/snooze', ['hours' => 'off']);
        $this->get('/market')->assertSee('Notifications are off')->assertSee('Turn on');

        $this->post('/notifications/snooze', ['hours' => 0]);
        $this->assertNull($ada->notificationSettings()->first()->snoozed_until);
    }

    public function test_only_the_offered_durations_are_accepted(): void
    {
        $ada = User::where('email', 'ada@example.com')->firstOrFail();

        $this->actingAs($ada)->post('/notifications/snooze', ['hours' => 5])->assertSessionHasErrors('hours');
    }
}
