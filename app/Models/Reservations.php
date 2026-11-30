<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservations extends Model
{
    use HasFactory;

    protected $fillable = [
        'reservation_number',
        'check_in',
        'check_out',
        'status',
        'guests_count',
        'subtotal',
        'tax',
        'discount',
        'total',
        'special_requests',
    ];

    protected function casts(): array
    {
        return [
            'check_in' => 'datetime',
            'check_out' => 'datetime',
            'subtotal' => 'decimal:2',
            'tax' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function guests(): BelongsToMany
    {
        return $this->belongsToMany(
            Guests::class,
            'reservation_guests',
            'reservation_id',
            'guest_id'
        )->withPivot('is_primary')
            ->withTimestamps();
    }

    public function rooms(): BelongsToMany
    {
        return $this->belongsToMany(
            Rooms::class,
            'reservation_rooms',
            'reservation_id',
            'room_id'
        )->withPivot('price_per_night')->withTimestamps();
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(
            Service::class,
            'reservation_services',
            'reservation_id',
            'service_id'
        )->withPivot([
            'quantity',
            'unit_price',
            'subtotal',
            'notes',
        ])->withTimestamps();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'reservation_id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'reservation_id');
    }
}
