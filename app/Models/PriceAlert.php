<?php

namespace App\Models;

use App\Enums\ListingKind;
use App\Enums\SpecialVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// "Tell me when this item is on sale for at most max_price." Created by create_price_alert() (schema.sql);
// the listing_price_alert trigger sends the notifications.
class PriceAlert extends Model
{
    protected $table = 'price_alert';

    public $timestamps = false;

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'edition' => SpecialVariant::class,
            'kind' => ListingKind::class,
            'max_price' => 'decimal:2',
            'min_float' => 'float',
            'max_float' => 'float',
            'pattern_seed' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    // Listings on the market right now that satisfy the alert at their current price. Uses the same
    // price_alert_matches() as the trigger, so the page and the notifications never disagree.
    public function matchingListings(): Builder
    {
        return Listing::query()->fromSub(Listing::activeForMarket(), 'listing')->select('listing.*')
            ->whereRaw('price_alert_matches((SELECT a FROM price_alert a WHERE a.id = ?), listing.id, listing.current_price)', [$this->id])
            ->orderBy('current_price')
            ->orderBy('id');
    }

    // The filters as short labels, e.g. ["StatTrak™", "Buy now", "Float 0–0.07", "Pattern 661"].
    public function conditions(): array
    {
        $conditions = [];
        if ($this->edition) {
            $conditions[] = $this->edition->label();
        }
        if ($this->kind) {
            $conditions[] = $this->kind === ListingKind::FixedPrice ? 'Buy now' : 'Auction';
        }
        if ($this->min_float !== null || $this->max_float !== null) {
            $conditions[] = 'Float '.($this->min_float ?? 0).'–'.($this->max_float ?? 1);
        }
        if ($this->pattern_seed !== null) {
            $conditions[] = 'Pattern '.$this->pattern_seed;
        }

        return $conditions;
    }
}
