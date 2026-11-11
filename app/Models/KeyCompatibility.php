<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class KeyCompatibility extends Pivot
{
    protected $table = 'key_compatibility';

    protected $foreignKey = 'key_id';

    protected $relatedKey = 'container_id';

    public $timestamps = false;

    protected $fillable = ['key_id', 'container_id'];

    public function key(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'key_id');
    }

    public function container(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'container_id');
    }
}
