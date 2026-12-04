<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionRecord extends Model
{
    protected $fillable = [
        'book_request_id',
        'actor_id',
        'action',
        'metadata',
        'latitude',
        'longitude',
        'previous_hash',
        'current_hash',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function bookRequest(): BelongsTo
    {
        return $this->belongsTo(BookRequest::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}