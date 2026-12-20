<?php

namespace App\Models;

use App\Enums\AccountState;
use App\Enums\ListingKind;
use App\Enums\ListingState;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    protected $table = 'user_account';

    // Disable default created_at and updated_at timestamps for this model.
    public $timestamps = false;

    private ?array $creditCache = null;

    /**
     * The attributes that are mass assignable.
     *
     * Only these fields may be filled using methods like create() or update().
     * This protects against mass-assignment vulnerabilities.
     *
     * @var list<string>
     */
    protected $fillable = ['display_name', 'email', 'biography', 'picture'];

    /**
     * The attributes that should be hidden when serializing the model
     * (e.g., to arrays or JSON).
     *
     * @var list<string>
     */
    protected $hidden = [
        'password_hash',
        'remember_token',
        'reset_token_hash',
        'reset_expires_at',
    ];

    /**
     * The attributes that should be cast to a specific type.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'state' => AccountState::class,
            'created_at' => 'datetime',
            'closed_at' => 'datetime',
            'reset_expires_at' => 'datetime',
        ];
    }

    // For the auth guard:
    public function getAuthPassword(): ?string
    {
        return $this->password_hash;
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    // True if this is the current password or one kept in password_history (filled by a trigger).
    public function hasUsedPassword(string $password): bool
    {
        $hashes = DB::table('password_history')->where('user_id', $this->id)->pluck('password_hash')->push($this->password_hash);

        return $hashes->contains(fn (?string $hash) => $hash !== null && Hash::check($password, $hash));
    }

    public function hasProfilePicture(): bool
    {
        return $this->picture !== null;
    }

    public function isActive(): bool
    {
        return $this->state === AccountState::Active;
    }

    public function hasExpiredInvitation(): bool
    {
        return $this->state === AccountState::Invited && $this->reset_expires_at?->isPast() === true;
    }

    public function steamConnection(): HasOne
    {
        return $this->hasOne(SteamConnection::class, 'user_id');
    }

    public function notificationSettings(): HasOne
    {
        return $this->hasOne(NotificationSettings::class, 'user_id');
    }

    public function instances(): HasMany
    {
        return $this->hasMany(ItemInstance::class, 'user_id');
    }

    public function inventory(): HasMany
    {
        // Sold copies remain associated with the seller for history.
        return $this->instances()->where('available', true)
            ->with('inventoryListing')
            ->orderByDesc('id');
    }

    public function listings(): HasManyThrough
    {
        return $this->hasManyThrough(Listing::class, ListingOwner::class, 'seller_id', 'id', 'id', 'listing_id');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class, 'bidder_id');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'buyer_id');
    }

    public function sellerRating(): object
    {
        return SellerRating::query()
            ->whereRelation('purchase.listing.seller', 'user_account.id', $this->id)
            ->toBase()
            ->selectRaw('avg(score) as average, count(*) as total')
            ->first();
    }

    public function credit(): array
    {
        if ($this->creditCache !== null) {
            return $this->creditCache;
        }
        $balance = (float) $this->creditMovements()->sum('amount');
        $holds = DB::table('credit_reservation as r')
            ->join('listing as l', 'l.id', '=', 'r.listing_id')
            ->join('item_snapshot as s', 's.id', '=', 'l.snapshot_id')
            ->where('r.user_id', $this->id)
            ->orderByDesc('r.amount')
            ->get(['r.listing_id', 's.observed_name as name', 'r.amount']);
        $reserved = (float) $holds->sum('amount');

        return $this->creditCache = [
            'total' => Format::credit($balance),
            'available' => Format::credit($balance - $reserved),
            'reserved' => Format::credit($reserved),
            'available_share' => $balance > 0 ? round(($balance - $reserved) / $balance * 100, 1) : 100,
            'holds' => $holds,
        ];
    }

    // The live feed keeps one user for a whole minute, so it reloads the credit before each card it sends.
    public function forgetCredit(): void
    {
        $this->creditCache = null;
    }

    public function creditMovements(): HasMany
    {
        return $this->hasMany(CreditMovement::class, 'user_id');
    }

    public function followedAuctions(): BelongsToMany
    {
        return $this->belongsToMany(Listing::class, 'auction_follow', 'user_id', 'listing_id')->using(AuctionFollow::class)
            ->where('listing.state', ListingState::Active)
            ->whereNull('listing.deleted_at');
    }

    // Live auctions I own, follow or bid on that end in the next 24 hours (US34).
    public function endingSoon(): Builder
    {
        return Listing::query()
            ->where('kind', ListingKind::Auction)
            ->where('listing.state', ListingState::Active)
            ->whereNull('listing.deleted_at')
            ->whereBetween('deadline', [now(), now()->addDay()])
            ->where(fn (Builder $query) => $query
                ->whereRelation('seller', 'user_account.id', $this->id)
                ->orWhereRelation('bids', 'bidder_id', $this->id)
                ->orWhereRelation('followers', 'user_account.id', $this->id));
    }

    private ?array $followedIds = null;

    // Loaded once per request, so item cards do not query one by one.
    public function follows(Listing $listing): bool
    {
        if ($this->followedIds === null) {
            $this->followedIds = $this->followedAuctions()->pluck('listing.id')->all();
        }

        return in_array($listing->id, $this->followedIds);
    }

    // The live feed keeps one user for a whole minute, so it reloads the follows before each card it sends.
    public function forgetFollows(): void
    {
        $this->followedIds = null;
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'recipient_id');
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'notification', 'recipient_id', 'event_id')->using(Notification::class)->withPivot('read_at');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ListingReport::class, 'reporter_id');
    }

    public function priceAlerts(): HasMany
    {
        return $this->hasMany(PriceAlert::class, 'user_id');
    }

    public function moderationActions(): HasMany
    {
        return $this->hasMany(ModerationAction::class, 'user_id');
    }
}
