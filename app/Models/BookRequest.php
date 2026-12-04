<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookRequest extends Model
{
    protected $fillable = [
        'book_id',
        'borrower_id',
        'owner_id',
        'status',
        'verification_code',
        'verification_expires_at',
        'verified_latitude',
        'verified_longitude',
        'distance_meters',
        'handoff_verified_at',
        'requested_at',
        'approved_at',
        'returned_at',
    ];

    protected $casts = [
        'verification_expires_at' => 'datetime',
        'handoff_verified_at'     => 'datetime',
        'requested_at'            => 'datetime',
        'approved_at'             => 'datetime',
        'returned_at'             => 'datetime',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function transactionRecords(): HasMany
    {
        return $this->hasMany(TransactionRecord::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}