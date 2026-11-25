<?php

namespace App\Models;

use App\Enums\ActionKind;
use App\Enums\ReportState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class ListingReport extends Model
{
    protected $table = 'listing_report';

    public $timestamps = false;

    protected $fillable = ['reason'];

    protected function casts(): array
    {
        return [
            'state' => ReportState::class,
            'created_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listing_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Administrator::class, 'reviewer_id');
    }

    // Review a report (change its state and record the review)
    public function review(ReportState $decision, Administrator $reviewer, string $reason): bool
    {
        if ($decision === ReportState::Open) {
            return false;
        }

        return DB::affectingStatement("
            with changed as (
                update listing_report
                set state = ?, reviewer_id = ?, reviewed_at = clock_timestamp(), decision_reason = ?
                where id = ? and state = 'open'
                returning listing_id
            )
            insert into moderation_action (administrator_id, kind, reason, listing_id)
            select ?, ?, ?, listing_id from changed
        ", [
            $decision->value, $reviewer->id, $reason, $this->id,
            $reviewer->id, ActionKind::ResolveReport->value, $reason,
        ]) === 1;
    }
}
