<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingSearch extends Model
{
    protected $table = 'listing_search';

    public $timestamps = false;

    protected $primaryKey = 'listing_id';

    public $incrementing = false;

    protected $fillable = [];

    protected $hidden = ['search_document'];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listing_id');
    }
}
