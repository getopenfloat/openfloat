<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class AuctionFollow extends Pivot
{
    protected $table = 'auction_follow';

    public $timestamps = false;

    protected $foreignKey = 'user_id';

    protected $relatedKey = 'listing_id';

    protected $fillable = ['user_id', 'listing_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listing_id');
    }
}
