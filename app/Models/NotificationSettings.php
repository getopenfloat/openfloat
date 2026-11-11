<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationSettings extends Model
{
    protected $table = 'notification_settings';

    public $timestamps = false;

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = ['snoozed_until', 'follow_bid', 'follow_ending', 'follow_ended', 'follow_deleted', 'follow_stopped', 'follow_winner'];

    protected function casts(): array
    {
        return [
            'snoozed_until' => 'datetime',
            'follow_bid' => 'boolean',
            'follow_ending' => 'boolean',
            'follow_ended' => 'boolean',
            'follow_deleted' => 'boolean',
            'follow_stopped' => 'boolean',
            'follow_winner' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
