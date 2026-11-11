<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * A marketplace administrator!
 */
class Administrator extends Authenticatable
{
    protected $table = 'administrator';

    /** We set created_at explicitly and have no updated_at column. */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = ['email', 'name'];

    /**
     * The attributes that should be hidden when serializing the model.
     *
     * @var list<string>
     */
    protected $hidden = ['password_hash'];

    /** Administrator accounts also have no remember-me column. */
    protected $rememberTokenName = '';

    /**
     * The attributes that should be cast to a specific type.
     *
     * The schema stores created_at as timestamptz and has no updated_at column.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    // For the auth guard:
    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function reviewedReports(): HasMany
    {
        return $this->hasMany(ListingReport::class, 'reviewer_id');
    }

    public function moderationActions(): HasMany
    {
        return $this->hasMany(ModerationAction::class, 'administrator_id');
    }
}
