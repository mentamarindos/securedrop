<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
/**
 * Breeze default User extended with SecretDrop relationships.
 * NOTE: MustVerifyEmail was removed for local dev to avoid the verified → guest
 * redirect loop. Re-add `implements MustVerifyEmail` before deploying to production.
 *   use Illuminate\Contracts\Auth\MustVerifyEmail;
 */
class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function secrets(): HasMany
    {
        return $this->hasMany(Secret::class, 'owner_id');
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class);
    }
}
