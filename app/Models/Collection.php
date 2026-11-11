<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Collection extends Model
{
    protected $table = 'collection';

    public $timestamps = false;

    protected $fillable = ['catalogue_code', 'name', 'description', 'image', 'release_date'];

    protected function casts(): array
    {
        return ['release_date' => 'date'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'collection_id');
    }
}
