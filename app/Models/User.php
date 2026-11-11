<?php

namespace App\Models;

use App\Enums\AccountState;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = "user_account";

    // Disable default created_at and updated_at timestamps for this model.
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * Only these fields may be filled using methods like create() or update().
     * This protects against mass-assignment vulnerabilities.
     *
     * @var list<string>
     */
    protected $fillable = ["display_name", "email", "biography", "picture"];

    /**
     * The attributes that should be hidden when serializing the model
     * (e.g., to arrays or JSON).
     *
     * @var list<string>
     */
    protected $hidden = [
        "password_hash",
        "reset_token_hash",
        "reset_expires_at",
    ];

    // No remember-me column.
    protected $rememberTokenName = "";

    /**
     * The attributes that should be cast to a specific type.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            "state" => AccountState::class,
            "created_at" => "datetime",
            "closed_at" => "datetime",
            "reset_expires_at" => "datetime",
        ];
    }

    // For the auth guard:
    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }
    public function getAuthPasswordName(): string
    {
        return "password_hash";
    }
}
