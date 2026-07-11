<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecretFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'secret_id',
        'path',
        'size',
        'mime',
        'checksum',
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    public function secret(): BelongsTo
    {
        return $this->belongsTo(Secret::class);
    }
}
