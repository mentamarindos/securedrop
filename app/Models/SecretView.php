<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecretView extends Model
{
    use HasFactory;

    protected $fillable = [
        'secret_id',
        'viewed_at',
        'ip_hash',
        'user_agent',
    ];

    protected $casts = [
        'viewed_at' => 'datetime',
    ];

    public function secret(): BelongsTo
    {
        return $this->belongsTo(Secret::class);
    }
}
