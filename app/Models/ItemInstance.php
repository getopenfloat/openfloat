<?php

namespace App\Models;

use App\Enums\Exterior;
use App\Enums\ItemOrigin;
use App\Enums\ListingState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class ItemInstance extends Model
{
    protected $table = 'item_instance';

    public $timestamps = false;

    protected $fillable = ['variant_id', 'float_value', 'pattern_seed'];

    protected $hidden = ['source_identity', 'asset_identifier'];

    protected function casts(): array
    {
        return [
            'origin' => ItemOrigin::class,
            'float_value' => 'float',
            'pattern_seed' => 'integer',
            'available' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function exterior(): ?Exterior
    {
        if ($this->float_value === null) {
            return null;
        }

        return match (true) {
            $this->float_value < 0.07 => Exterior::FactoryNew,
            $this->float_value < 0.15 => Exterior::MinimalWear,
            $this->float_value < 0.38 => Exterior::FieldTested,
            $this->float_value < 0.45 => Exterior::WellWorn,
            default => Exterior::BattleScarred,
        };
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ItemVariant::class, 'variant_id');
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(ItemSnapshot::class, 'instance_id');
    }

    public function currentSnapshot(): HasOne
    {
        return $this->hasOne(ItemSnapshot::class, 'instance_id')->whereNull('sealed_at');
    }

    public function listings(): HasManyThrough
    {
        return $this->hasManyThrough(Listing::class, ItemSnapshot::class, 'instance_id', 'snapshot_id');
    }

    public function latestDraft(): HasOneThrough
    {
        return $this->hasOneThrough(Listing::class, ItemSnapshot::class, 'instance_id', 'snapshot_id')
            ->where('listing.state', ListingState::Draft)
            ->whereNull('listing.deleted_at')
            ->orderByDesc('listing.id')->limit(1);
    }

    public function activeListing(): HasOneThrough
    {
        return $this->hasOneThrough(Listing::class, ItemSnapshot::class, 'instance_id', 'snapshot_id')
            ->where('listing.state', ListingState::Active)
            ->whereNull('listing.deleted_at')
            ->orderByDesc('listing.id')->limit(1);
    }
}
