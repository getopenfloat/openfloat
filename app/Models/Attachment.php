<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attachment extends Model
{
    protected $table = 'attachment';

    public $timestamps = false;

    protected $fillable = ['variant_id', 'attachment_index', 'slot', 'wear', 'pattern_seed', 'offset_x', 'offset_y', 'offset_z', 'rotation', 'scale'];

    protected function casts(): array
    {
        return [
            'attachment_index' => 'integer',
            'slot' => 'integer',
            'pattern_seed' => 'integer',
            'wear' => 'float',
            'offset_x' => 'float',
            'offset_y' => 'float',
            'offset_z' => 'float',
            'rotation' => 'float',
            'scale' => 'float',
        ];
    }

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(ItemSnapshot::class, 'snapshot_id');
    }

    // Which sticker/charm/patch does it actually represent
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ItemVariant::class, 'variant_id');
    }
}
