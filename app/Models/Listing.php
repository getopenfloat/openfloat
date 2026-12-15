<?php

namespace App\Models;

use App\Enums\ListingKind;
use App\Enums\ListingState;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Support\Facades\DB;

class Listing extends Model
{
    public const ITEM_RELATIONS = [
        'snapshot.instance.variant.item.rarity',
        'snapshot.instance.variant.item.category.parent',
        'snapshot.attachments.variant.item.category',
    ];

    protected $table = 'listing';

    public $timestamps = false;

    protected $fillable = ['kind', 'title', 'description', 'price', 'deadline'];

    public const DETAIL_RELATIONS = [
        'seller',
        'leadingBid',
        'purchase.buyer',
        ...self::ITEM_RELATIONS,
        'snapshot.instance.variant.item.category.parent.parent',
        'snapshot.instance.variant.item.collection',
        'snapshot.instance.variant.item.enclosedSticker.rarity',
        'snapshot.instance.variant.item.contents.item.rarity',
        'snapshot.instance.variant.item.keys.rarity',
        'snapshot.instance.variant.item.containers.rarity',
    ];

    // Auctions past their deadline still read 'active' until the scheduler closes them, so the deadline is checked here too.
    public static function activeForMarket(): Builder
    {
        return static::query()
            ->select('listing.*')
            ->selectRaw('COALESCE((SELECT max(amount) FROM bid WHERE bid.listing_id = listing.id), price) AS current_price')
            ->where('state', ListingState::Active)
            ->whereNull('deleted_at')
            ->where(function (Builder $query) {
                $query->where('kind', ListingKind::FixedPrice)
                    ->orWhere(function (Builder $query) {
                        $query->where('kind', ListingKind::Auction)
                            ->whereRaw('deadline > clock_timestamp()');
                    });
            });
    }

    protected function casts(): array
    {
        return [
            'kind' => ListingKind::class,
            'state' => ListingState::class,
            'price' => 'decimal:2',
            'deadline' => 'datetime',
            'created_at' => 'datetime',
            'published_at' => 'datetime',
            'ended_at' => 'datetime',
            'deleted_at' => 'datetime',
            'redacted_at' => 'datetime',
        ];
    }

    public function displayTitle(): string
    {
        return $this->title ?? $this->snapshot->observed_name ?? $this->snapshot->instance->variant->item->name;
    }

    /** Other active listings of the same edition, cheapest first. */
    public function similar(int $limit = 5): Collection
    {
        return static::activeForMarket()
            ->whereRelation('snapshot.instance', 'variant_id', $this->snapshot->instance->variant_id)
            ->whereKeyNot($this->id)
            ->with(['snapshot.instance.variant.item', 'snapshot.attachments.variant.item'])
            ->orderBy('current_price')
            ->limit($limit)
            ->get();
    }

    public function recentSales(int $limit = 30): Collection
    {
        return Purchase::query()
            ->whereRelation('listing.snapshot.instance', 'variant_id', $this->snapshot->instance->variant_id)
            ->with('listing.snapshot.instance')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    public function topBids(int $limit = 10): Collection
    {
        return $this->bids()->with('bidder')->orderByDesc('amount')->limit($limit)->get();
    }

    public function isAuction(): bool
    {
        return $this->kind === ListingKind::Auction;
    }

    public function isOpen(): bool
    {
        return $this->state === ListingState::Active && $this->deleted_at === null;
    }

    public function isPending(): bool
    {
        return $this->isOpen() && $this->deadline?->isPast() === true;
    }

    public function isOwnedBy(?int $userId): bool
    {
        return $userId !== null && (string) $userId === (string) $this->snapshot->instance->user_id;
    }

    public function currentPrice(): ?string
    {
        return $this->leadingBid?->amount ?? $this->price;
    }

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(ItemSnapshot::class, 'snapshot_id');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class, 'listing_id');
    }

    public function automaticBidLimit(int $bidderId): ?string
    {
        return DB::table('automatic_bid_limit')
            ->where('listing_id', $this->id)
            ->where('bidder_id', $bidderId)
            ->value('maximum_amount');
    }

    public function leadingBid(): HasOne
    {
        return $this->hasOne(Bid::class, 'listing_id')->ofMany('amount', 'max');
    }

    public function purchase(): HasOne
    {
        return $this->hasOne(Purchase::class, 'listing_id');
    }

    public function search(): HasOne
    {
        return $this->hasOne(ListingSearch::class, 'listing_id');
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'auction_follow', 'listing_id', 'user_id')->using(AuctionFollow::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ListingReport::class, 'listing_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'listing_id');
    }

    public function moderationActions(): HasMany
    {
        return $this->hasMany(ModerationAction::class, 'listing_id');
    }

    public function instance(): HasOneThrough
    {
        return $this->hasOneThrough(ItemInstance::class, ItemSnapshot::class, 'id', 'id', 'snapshot_id', 'instance_id');
    }

    public function seller(): HasOneThrough
    {
        return $this->hasOneThrough(User::class, ListingOwner::class, 'listing_id', 'id', 'id', 'seller_id');
    }
}
