<?php

namespace App\Models;

use App\Enums\Exterior;
use App\Enums\ItemOrigin;
use App\Enums\ListingState;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Support\Facades\DB;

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

        return Exterior::forFloat($this->float_value);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ItemVariant::class, 'variant_id');
    }

    /** The purchase that gave the current owner this copy, if they bought it here. */
    public function acquiredPurchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'acquired_purchase_id');
    }

    /**
     * Every sale of this item on OpenFloat, newest first: its own sale and the
     * sales of the copies it came from (get_item_trades in schema.sql).
     */
    public function trades(): Collection
    {
        $ids = array_column(DB::select('SELECT purchase_id FROM get_item_trades(?)', [$this->id]), 'purchase_id');

        $purchases = Purchase::with(['buyer', 'listing.seller'])->findMany($ids)->keyBy('id');

        return new Collection(array_map(fn ($id) => $purchases[$id], $ids));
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

    public function inventoryListing(): HasOneThrough
    {
        return $this->hasOneThrough(Listing::class, ItemSnapshot::class, 'instance_id', 'snapshot_id')
            ->whereNull('listing.deleted_at')
            ->orderByRaw('CASE listing.state WHEN ? THEN 0 WHEN ? THEN 1 ELSE 2 END', [
                ListingState::Active->value,
                ListingState::Draft->value,
            ])
            ->orderByDesc('listing.id')->limit(1);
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
