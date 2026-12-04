<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    //
    use HasFactory;

    protected $fillable = [

    'user_id',
    'title',
    'author',
    'isbn',
    'description',
    'condition',
    'cover_image',
    'status',
    'location_name',
    'latitude',
    'longitude',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(BookRequest::class);
    }

    public function reviews(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function averageRating(): ?float
    {
        $avg = $this->reviews()->avg('rating');
        return $avg !== null ? round((float) $avg, 1) : null;
    }
}
