<?php

namespace App\Models;

use App\Enums\NotificationKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $table = 'event';

    public $timestamps = false;

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'kind' => NotificationKind::class,
            'created_at' => 'datetime',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listing_id');
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'event_id');
    }

    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'notification', 'event_id', 'recipient_id')->using(Notification::class)->withPivot('read_at');
    }
}
