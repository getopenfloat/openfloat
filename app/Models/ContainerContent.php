<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class ContainerContent extends Pivot
{
    protected $table = 'container_content';

    protected $foreignKey = 'container_id';

    protected $relatedKey = 'variant_id';

    public $timestamps = false;

    protected $fillable = ['container_id', 'variant_id'];

    public function container(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'container_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ItemVariant::class, 'variant_id');
    }
}
