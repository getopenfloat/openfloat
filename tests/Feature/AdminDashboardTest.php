<?php

namespace Tests\Feature;

use App\Models\Administrator;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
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

    public function test_total_users_includes_blocked_accounts_and_excludes_closed_accounts(): void
    {
        DB::table('user_account')->update(['created_at' => now()->subDays(30)]);
        DB::table('user_account')->where('id', 1)->update(['created_at' => now()->subDay()]);
        DB::table('user_account')->where('id', 4)->update(['state' => 'blocked']);
        DB::table('user_account')->insert([
            'display_name' => 'Deleted user',
            'state' => 'closed',
            'created_at' => now()->subDays(30),
            'closed_at' => now(),
        ]);

        $this->actingAs(Administrator::first(), 'admin')->get('/admin/home')
            ->assertOk()
            ->assertViewHas('totalUsers', 4)
            ->assertViewHas('activeListings', 5)
            ->assertViewHas('registrationTrend', ['current' => 1, 'previous' => 0, 'percentage' => 0.0])
            ->assertViewHas('pendingReportsCount', 0)
            ->assertSee('No reports are awaiting review.')
            ->assertSee('Pending reports')
            ->assertSee('Total users')
            ->assertDontSee('New users')
            ->assertDontSee('Active accounts')
            ->assertDontSee('aria-label="Notifications"', false)
            ->assertDontSee('href="'.route('market').'"', false);
    }

    #[DataProvider('registrationTrends')]
    public function test_registration_trends_compare_adjacent_weeks(int $current, int $previous, float $percentage, string $label): void
    {
        $this->travelTo(now()->startOfSecond());
        DB::table('user_account')->update(['created_at' => now()->subDays(30)]);

        foreach (['current' => $current, 'previous' => $previous] as $period => $count) {
            for ($index = 0; $index < $count; $index++) {
                DB::table('user_account')->insert([
                    'email' => "trend-{$period}-{$index}@example.com",
                    'display_name' => 'Trend user',
                    'password_hash' => 'unused-test-password-hash',
                    'created_at' => now()->subDays($period === 'current' ? 1 : 8),
                ]);
            }
        }

        $response = $this->actingAs(Administrator::first(), 'admin')->get('/admin/home')
            ->assertOk()
            ->assertViewHas('registrationTrend', compact('current', 'previous', 'percentage'));

        $this->assertStringContainsString($label, preg_replace('/\s+/', ' ', strip_tags($response->getContent())));
        $response->assertDontSee('New in the last 7 days')
            ->assertDontSee('-0%');

        if ($percentage === 0.0) {
            $response->assertSee('text-foreground/70', false)
                ->assertDontSee('text-success', false)
                ->assertDontSee('text-destructive', false);
        }
    }

    public static function registrationTrends(): array
    {
        return [
            'increase' => [6, 4, 50.0, '+50% in the last 7 days'],
            'decrease' => [1, 3, -66.7, '-66.7% in the last 7 days'],
            'no new registrations' => [0, 3, -100.0, '-100% in the last 7 days'],
            'zero baseline' => [2, 0, 0.0, '0% in the last 7 days'],
            'both empty' => [0, 0, 0.0, '0% in the last 7 days'],
            'unchanged' => [2, 2, 0.0, '0% in the last 7 days'],
        ];
    }

    public function test_registration_periods_do_not_overlap_at_the_seven_day_boundary(): void
    {
        $this->travelTo(now()->startOfSecond());
        DB::table('user_account')->where('id', 1)->update(['created_at' => now()->subDays(7)]);
        DB::table('user_account')->where('id', 2)->update(['created_at' => now()->subDays(14)]);
        DB::table('user_account')->where('id', 3)->update(['created_at' => now()->subDays(14)->subSecond()]);
        DB::table('user_account')->where('id', 4)->update(['created_at' => now()->addSecond()]);

        $this->actingAs(Administrator::first(), 'admin')->get('/admin/home')
            ->assertOk()
            ->assertViewHas('registrationTrend', ['current' => 1, 'previous' => 1, 'percentage' => 0.0]);
    }

    public function test_the_dashboard_shows_only_the_five_oldest_open_reports(): void
    {
        $reportIds = [];
        for ($index = 0; $index < 6; $index++) {
            $reportIds[] = DB::table('listing_report')->insertGetId([
                'reporter_id' => 2,
                'listing_id' => 1,
                'reason' => 'Pending example '.$index,
                'created_at' => now()->subDays(6 - $index),
            ]);
        }

        $this->actingAs(Administrator::first(), 'admin')->get('/admin/home')
            ->assertOk()
            ->assertViewHas('pendingReportsCount', 6)
            ->assertViewHas('pendingReports', fn ($reports) => $reports->pluck('id')->all() === array_slice($reportIds, 0, 5))
            ->assertSeeInOrder(['Pending example 0', 'Pending example 1', 'Pending example 2', 'Pending example 3', 'Pending example 4'])
            ->assertDontSee('Pending example 5')
            ->assertDontSee('Please check the sticker description.');
    }

    public function test_the_dashboard_shows_the_five_latest_moderation_actions(): void
    {
        $actionIds = [];
        for ($index = 0; $index < 6; $index++) {
            $userId = DB::table('user_account')->insertGetId([
                'email' => "activity-target-{$index}@example.com",
                'display_name' => 'Activity target '.$index,
                'password_hash' => 'unused-test-password-hash',
            ]);
            $actionIds[] = DB::table('moderation_action')->insertGetId([
                'administrator_id' => 1,
                'kind' => 'edit_user',
                'reason' => 'Moderation example '.$index,
                'user_id' => $userId,
                'created_at' => now()->addSeconds($index + 1),
            ]);
        }

        $this->actingAs(Administrator::first(), 'admin')->get('/admin/home')
            ->assertOk()
            ->assertViewHas('recentActions', fn ($actions) => $actions->pluck('id')->all() === array_slice(array_reverse($actionIds), 0, 5))
            ->assertSeeInOrder(['Activity target 5', 'Activity target 4', 'Activity target 3', 'Activity target 2', 'Activity target 1'])
            ->assertDontSee('Activity target 0')
            ->assertSee('Moderator')
            ->assertSee('Edit User');
    }

    public function test_unimplemented_management_sections_have_no_links_or_pages(): void
    {
        $this->actingAs(Administrator::first(), 'admin');
        $response = $this->get('/admin/home')->assertOk()
            ->assertSee('href="'.route('admin.home').'"', false);

        foreach (['users' => 'Users', 'listings' => 'Listings', 'reports' => 'Reports'] as $page => $label) {
            $response->assertSee($label)
                ->assertDontSee('href="'.url('/admin/'.$page), false);
            $this->get('/admin/'.$page)->assertNotFound();
        }
    }

    public function test_public_navigation_keeps_the_marketplace_links(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('href="'.route('market').'"', false)
            ->assertDontSee('aria-label="Administration"', false);
    }
}
