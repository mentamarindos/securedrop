<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only lifecycle ledger. Only created_at is tracked (design: no
 * updated_at) and the model does not manage auto-timestamps beyond it.
 */
class AuditLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    const CREATED_AT = 'created_at';

    protected $fillable = [
        'secret_id',
        'user_id',
        'event',
        'metadata',
        'created_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    public function secret(): BelongsTo
    {
        return $this->belongsTo(Secret::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
