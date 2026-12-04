<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kyc extends Model
{
    use HasFactory;

    // Explicitly set table name if different from the default plural 'kycs'
    protected $table = 'kycs';

    protected $fillable = [
        'user_id',
        'status',
        'kycaid_applicant_id',
        'id_document_path',
        'selfie_path',
        'rejection_reason',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
    ];

    /**
     * Relationship to the user who submitted the KYC.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}