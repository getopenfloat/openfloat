<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Item extends Model
{
    protected $table = 'item';

    public $timestamps = false;

    protected $fillable = [
        'catalogue_code', 'name', 'description', 'image', 'category_id', 'rarity_id', 'collection_id',
        'definition_index', 'paint_index', 'phase', 'effect', 'tint', 'team', 'video',
        'min_float', 'max_float', 'enclosed_sticker_id',
    ];

    protected function casts(): array
    {
        return ['min_float' => 'float', 'max_float' => 'float'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function rarity(): BelongsTo
    {
        return $this->belongsTo(Rarity::class, 'rarity_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ItemVariant::class, 'item_id');
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class, 'collection_id');
    }

    // The sticker inside this slab
    public function enclosedSticker(): BelongsTo
    {
        return $this->belongsTo(self::class, 'enclosed_sticker_id');
    }

    // The slab that contains this sticker
    public function slab(): HasOne
    {
        return $this->hasOne(self::class, 'enclosed_sticker_id');
    }

    // For a container, the item variants it can drop
    public function contents(): BelongsToMany
    {
        return $this->belongsToMany(ItemVariant::class, 'container_content', 'container_id', 'variant_id')
            ->using(ContainerContent::class);
    }

    // For a container, the keys that can open it
    public function keys(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'key_compatibility', 'container_id', 'key_id')
            ->using(KeyCompatibility::class);
    }

    // For a key, the containers it can open
    public function containers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'key_compatibility', 'key_id', 'container_id')
            ->using(KeyCompatibility::class);
    }
}
