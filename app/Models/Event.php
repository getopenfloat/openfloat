<?php

namespace App\Models;

use App\Enums\NotificationKind;
use App\Support\Format;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $table = 'event';

    public $timestamps = false;

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'kind' => NotificationKind::class,
            'created_at' => 'datetime',
        ];
    }

    // The database only stores the kind, so the text is built here for whoever reads it.
    public function message(User $reader): string
    {
        $purchase = $this->purchase ?? $this->listing?->purchase;
        $listing = $this->listing ?? $purchase?->listing;
        $item = $listing?->snapshot?->observed_name ?? 'An item';
        $price = $purchase ? Format::credit($purchase->amount).' credits' : '';
        $buyer = $purchase && (int) $purchase->buyer_id === (int) $reader->id ? 'you' : $purchase?->buyer->display_name;

        return match ($this->kind) {
            NotificationKind::NewBid => "New bid on {$item}.",
            NotificationKind::Ending => "{$item} ends in less than 15 minutes.",
            NotificationKind::Ended => $purchase ? "{$item} ended. Won by {$buyer} for {$price}." : "{$item} ended without bids.",
            NotificationKind::Winner => $buyer === 'you' ? "You won {$item} for {$price}." : "{$item} was won by {$buyer} for {$price}.",
            NotificationKind::Deleted => "{$item} was deleted.",
            NotificationKind::Stopped => "{$item} was stopped.",
            NotificationKind::Purchase => $buyer === 'you' ? "You bought {$item} for {$price}." : "{$buyer} bought your {$item} for {$price}.",
            NotificationKind::PriceAlert => "{$item} is on sale for ".Format::credit($listing?->price ?? 0).' credits, within your price alert.',
        };
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listing_id');
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'event_id');
    }

    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'notification', 'event_id', 'recipient_id')->using(Notification::class)->withPivot('read_at');
    }
}
