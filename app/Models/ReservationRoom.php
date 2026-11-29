<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservationRoom extends Model
{
    use HasFactory;

    protected $fillable = [
        'reservation_id',
        'room_id',
        'price_per_night',
        'nights',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'price_per_night' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservations::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Rooms::class);
    }
}