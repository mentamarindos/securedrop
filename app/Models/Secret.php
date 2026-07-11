<?php

namespace App\Models;

use App\Services\SecretIdGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The vault row. The server NEVER sees the plaintext nor the decryption key.
 * The id is a non-sequential CSPRNG string (>=112-bit), not an auto-increment.
 */
class Secret extends Model
{
    use HasFactory;

    /** Non-sequential, URL-safe random string primary key. */
    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'owner_id',
        'title',
        'encrypted_payload',
        'iv',
        'expires_at',
        'max_views',
        'current_views',
        'password_hash',
        'wrapped_key',
        'wrap_iv',
        'salt',
        'burn_after_read',
        'burn_after_download',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'max_views' => 'integer',
        'current_views' => 'integer',
        'burn_after_read' => 'boolean',
        'burn_after_download' => 'boolean',
    ];

    /**
     * Wire the >=112-bit CSPRNG id into every creation path (Livewire,
     * controller, factory, seeder). The migration column width is only a
     * fallback container — the real id is never sequential/auto-increment.
     */
    protected static function booted(): void
    {
        static::creating(function (self $secret) {
            if (empty($secret->id)) {
                $secret->id = SecretIdGenerator::generate();
            }
        });
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(SecretFile::class);
    }

    public function views(): HasMany
    {
        return $this->hasMany(SecretView::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /** Secrets that are not yet expired and still have views remaining. */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where(function (Builder $q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            })
            ->where(function (Builder $q) {
                $q->whereNull('max_views')->orWhereColumn('current_views', '<', 'max_views');
            });
    }

    /** Secrets whose expiration window has passed. */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereNotNull('expires_at')->where('expires_at', '<', now());
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function viewsExhausted(): bool
    {
        return $this->max_views !== null && $this->current_views >= $this->max_views;
    }
}
