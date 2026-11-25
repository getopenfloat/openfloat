<?php

namespace Tests\Feature;

use App\Enums\ReportState;
use App\Models\Administrator;
use App\Models\ListingReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminReportsTest extends TestCase
{
    public function test_only_administrators_can_view_and_review_reports(): void
    {
        $this->get(route('admin.reports'))->assertRedirect(route('admin.login'));

        $this->actingAs(User::findOrFail(1));
        $this->get(route('admin.reports.show', 1))->assertRedirect(route('admin.login'));
        $this->post(route('admin.reports.review', 1), ['decision' => 'resolved', 'reason' => 'Reviewed'])
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_browse_and_inspect_open_and_closed_reports(): void
    {
        $this->withoutVite();
        $this->actingAs(Administrator::firstOrFail(), 'admin');

        DB::beginTransaction();
        try {
            $open = $this->reportListing(1, 'Full report with details about a misleading description.');
            $closed = ListingReport::where('state', ReportState::Dismissed)->firstOrFail();

            $this->get(route('admin.reports', ['state' => 'open']))
                ->assertOk()
                ->assertSeeTextInOrder(['Listing Name', 'Reason', 'Reporter', 'Reported', 'State', 'Actions'])
                ->assertSeeText('Redline with Crown')
                ->assertSee('href="'.route('listings.show', 1).'"', false)
                ->assertSee(route('admin.reports.show', ['report' => $open, 'state' => 'open']))
                ->assertSee(route('admin.reports.review', ['report' => $open, 'state' => 'open']))
                ->assertSeeTextInOrder(['Inspect', 'Dismiss', 'Resolve'])
                ->assertSee('name="decision" value="dismissed"', false)
                ->assertSee('name="decision" value="resolved"', false)
                ->assertSeeInOrder(['Moderation reason', 'name="reason"', 'Moderation reason', 'name="reason"'], false)
                ->assertDontSeeText($closed->reason);

            $this->get(route('admin.reports.show', $open))
                ->assertOk()
                ->assertSeeText($open->reason)
                ->assertSeeText($open->reporter->display_name)
                ->assertDontSeeText('Resolution reason');
            $this->get(route('admin.reports.show', $closed))
                ->assertOk()
                ->assertSeeText('Dismissed')
                ->assertSeeText($closed->decision_reason);
        } finally {
            DB::rollBack();
        }
    }

    public static function decisions(): array
    {
        return [
            'resolve' => [ReportState::Resolved, 'Resolution reason'],
            'dismiss' => [ReportState::Dismissed, 'Dismissal reason'],
        ];
    }

    #[DataProvider('decisions')]
    public function test_review_updates_the_expected_reports_and_records_one_audit_entry(ReportState $decision, string $reasonLabel): void
    {
        $this->withoutVite();
        $admin = Administrator::firstOrFail();
        $this->actingAs($admin, 'admin');

        DB::beginTransaction();
        try {
            $report = $this->reportListing(1, 'First report');
            $other = $this->reportListing(1, 'Second report');
            $unrelated = $this->reportListing(2, 'Report for another listing');
            $dismissed = ListingReport::where('listing_id', 1)->where('state', ReportState::Dismissed)->firstOrFail();
            $reviewUrl = route('admin.reports.review', $report);
            $reason = 'Moderation decision for the first report.';
            $input = ['decision' => $decision->value, 'reason' => $reason];

            $this->post($reviewUrl, ['reason' => $reason])->assertUnprocessable();
            $this->post($reviewUrl, [...$input, 'decision' => 'open'])->assertUnprocessable();
            $this->post($reviewUrl, [...$input, 'reason' => '   '])
                ->assertUnprocessable()
                ->assertSeeText('Enter a moderation reason.');
            $this->assertSame(ReportState::Open, $report->fresh()->state);

            $this->assertFalse($report->review(ReportState::Open, $admin, $reason));
            $this->post($reviewUrl, $input)->assertRedirect(route('admin.reports.show', $report));
            $this->assertDatabaseHas('listing_report', [
                'id' => $report->id,
                'state' => $decision->value,
                'reviewer_id' => $admin->id,
                'decision_reason' => $reason,
            ]);
            $this->assertNotNull($report->fresh()->reviewed_at);
            $this->assertSame(ReportState::Open, $other->fresh()->state);
            $this->assertSame(ReportState::Open, $unrelated->fresh()->state);
            $this->assertSame($dismissed->getRawOriginal(), $dismissed->fresh()->getRawOriginal());

            $this->get(route('admin.reports.show', $report))
                ->assertOk()
                ->assertSeeTextInOrder([ucfirst($decision->value), $reasonLabel, $reason]);
            $this->get(route('admin.reports', ['state' => $decision->value]))
                ->assertOk()
                ->assertSeeTextInOrder([$report->reason, ucfirst($decision->value)])
                ->assertDontSee(route('admin.reports.review', ['report' => $report, 'state' => $decision->value]));

            $newReport = $this->reportListing(1, 'New report after review');
            $this->post($reviewUrl, ['decision' => 'resolved', 'reason' => 'Repeated'])
                ->assertUnprocessable();
            $this->assertSame($decision, $report->fresh()->state);
            $this->assertSame(ReportState::Open, $newReport->fresh()->state);
            $this->assertSame(1, DB::table('moderation_action')
                ->where('administrator_id', $admin->id)
                ->where('listing_id', 1)
                ->where('kind', 'resolve_report')
                ->where('reason', $reason)
                ->count());
            $this->assertDatabaseMissing('moderation_action', ['kind' => 'resolve_report', 'reason' => 'Repeated']);
        } finally {
            DB::rollBack();
        }
    }

    public function test_ajax_filters_and_pagination_return_only_the_reports_table(): void
    {
        $this->withoutVite();
        $this->actingAs(Administrator::firstOrFail(), 'admin');
        $headers = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html'];
        $filters = ['state' => 'open'];
        $secondPage = route('admin.reports', [...$filters, 'page' => 2]);

        DB::beginTransaction();
        try {
            for ($i = 1; $i <= 9; $i++) {
                $this->reportListing(1, "Test report {$i}");
            }

            $this->get(route('admin.reports', ['state' => 'unknown']), $headers)->assertUnprocessable();
            $this->get(route('admin.reports', ['page' => 0]))
                ->assertRedirect(route('admin.reports'))->assertSessionHasErrors('page');

            $this->get(route('admin.reports', $filters), $headers)
                ->assertOk()
                ->assertHeader('Vary', 'X-Requested-With')
                ->assertViewIs('partials.admin-reports-table')
                ->assertDontSee('data-admin-filters')
                ->assertSee($secondPage)
                ->assertSeeText('Test report 9')
                ->assertDontSeeText('Test report 1')
                ->assertDontSeeText('Dismissed');
            $this->get($secondPage, $headers)
                ->assertOk()
                ->assertViewIs('partials.admin-reports-table')
                ->assertSeeText('Test report 1')
                ->assertDontSeeText('Test report 9');
            $this->get(route('admin.reports', $filters))
                ->assertOk()
                ->assertViewIs('admin.reports')
                ->assertSee('data-admin-filters');
        } finally {
            DB::rollBack();
        }
    }

    private function reportListing(int $listingId, string $reason): ListingReport
    {
        $id = DB::table('listing_report')->insertGetId([
            'listing_id' => $listingId,
            'reporter_id' => 2,
            'reason' => $reason,
        ]);

        return ListingReport::findOrFail($id);
    }
}
