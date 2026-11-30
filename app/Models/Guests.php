<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Guests extends Model
{
    use HasFactory;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'nationality',
        'id_document',
        'date_of_birth',
        'address',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
        ];
    }

    public function reservations(): BelongsToMany
    {
        return $this->belongsToMany(
            Reservations::class,
            'reservation_guests',
            'guest_id',
            'reservation_id'
        )->withPivot('is_primary')
            ->withTimestamps();
    }

    public function requests(): HasMany
    {
        return $this->hasMany(GuestRequest::class, 'guest_id');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'guest_id');
    }
}
