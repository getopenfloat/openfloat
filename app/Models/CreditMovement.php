<?php

namespace App\Models;

use App\Enums\MovementKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditMovement extends Model
{
    protected $table = 'credit_movement';

    public $timestamps = false;

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'kind' => MovementKind::class,
            'amount' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }
}
