<?php

namespace App\Models;

use App\Enums\RefreshResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SteamConnection extends Model
{
    protected $table = 'steam_connection';

    public $timestamps = false;

    protected $fillable = ['steam_identity', 'auto_refresh'];

    protected $hidden = ['steam_identity'];

    protected function casts(): array
    {
        return [
            'sync_result' => RefreshResult::class,
            'auto_refresh' => 'boolean',
            'connected_at' => 'datetime',
            'last_synced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
