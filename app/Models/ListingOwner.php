<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingOwner extends Model
{
    protected $table = 'listing_owner';

    public $timestamps = false;

    protected $primaryKey = 'listing_id';

    public $incrementing = false;

    protected $fillable = [];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listing_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function instance(): BelongsTo
    {
        return $this->belongsTo(ItemInstance::class, 'instance_id');
    }
}
