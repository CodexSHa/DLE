<?php
//Eloquent ORM Model that acts as the bridge between PHP code and the users database tables.
//Uses assinment protection $fillable. Prevent users from injecting unauthorized data like forcing admin = 1.
namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone_number',
        'address',
        'role', //Added
        'identity_number',
        'identity_document',
        'verification_status',
        'kycaid_applicant_id',
        'kycaid_verification_id',
        'kyc_status',
        'trust_score',
        'telegram_chat_id'
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    //Helper method to check admin status
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

        public function kyc()
    {
        return $this->hasOne(Kyc::class);
    }


    //Relationships methods books
    public function books()
    {
        return $this->hasMany(Book::class);
    }

    public function sentBookRequests(): HasMany
    {
        return $this->hasMany(BookRequest::class, 'borrower_id');
    }

    public function receivedBookRequests(): HasMany
    {
        return $this->hasMany(BookRequest::class, 'owner_id');
    }

    public function reviewsReceived(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Review::class, 'reviewee_id');
    }

    public function unreadMessagesCount(): int
    {
        return Message::where('receiver_id', $this->id)
            ->whereNull('read_at')
            ->count();
    }
}
