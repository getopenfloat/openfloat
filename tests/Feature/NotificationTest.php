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
    }

    public function test_opening_the_panel_marks_notifications_as_read(): void
    {
        $bruno = User::where('email', 'bruno@example.com')->firstOrFail();
        $this->assertTrue($bruno->notifications()->whereNull('read_at')->exists());

        $this->actingAs($bruno)->post('/notifications/read')->assertNoContent();

        $this->assertFalse($bruno->notifications()->whereNull('read_at')->exists());
    }
}
