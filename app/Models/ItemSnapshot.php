<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ItemSnapshot extends Model
{
    protected $table = 'item_snapshot';

    public $timestamps = false;

    protected $fillable = ['observed_name', 'custom_name', 'counter', 'tradable', 'marketable', 'tradable_after', 'inspect_link'];

    protected function casts(): array
    {
        return [
            'counter' => 'integer',
            'tradable' => 'boolean',
            'marketable' => 'boolean',
            'recorded_at' => 'datetime',
            'sealed_at' => 'datetime',
            'tradable_after' => 'datetime',
        ];
    }

    public function instance(): BelongsTo
    {
        return $this->belongsTo(ItemInstance::class, 'instance_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'snapshot_id');
    }

    public function listing(): HasOne
    {
        return $this->hasOne(Listing::class, 'snapshot_id');
    }
}
