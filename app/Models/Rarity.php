<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rarity extends Model
{
    protected $table = 'rarity';

    public $timestamps = false;

    protected $fillable = ['code', 'name', 'color', 'image'];

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'rarity_id');
    }
}
