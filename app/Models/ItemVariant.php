<?php

namespace App\Models;

use App\Enums\SpecialVariant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItemVariant extends Model
{
    protected $table = 'item_variant';

    public $timestamps = false;

    protected $fillable = ['item_id', 'edition', 'image'];

    protected function casts(): array
    {
        return [
            'edition' => SpecialVariant::class,
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function instances(): HasMany
    {
        return $this->hasMany(ItemInstance::class, 'variant_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'variant_id');
    }

    public function containers(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'container_content', 'variant_id', 'container_id')
            ->using(ContainerContent::class);
    }
}
