<?php

namespace App\Models;

use App\Enums\AttachmentKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttachmentRule extends Model
{
    protected $table = 'attachment_rule';

    public $timestamps = false;

    protected $fillable = ['category_id', 'kind', 'slot_count'];

    protected function casts(): array
    {
        return [
            'kind' => AttachmentKind::class,
            'slot_count' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }
}
