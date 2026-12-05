<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingStay extends Model
{
    protected $table = 'booking_stays';

    protected $primaryKey = 'booking_stay_id';

    protected $fillable = [
        'booking_id',
        'position',
        'check_in',
        'check_out',
        'checked_in_at',
        'checked_out_at',
        'early_checkout_reason',
    ];

    protected $casts = [
        'position' => 'integer',
        'check_in' => 'datetime',
        'check_out' => 'datetime',
        'checked_in_at' => 'datetime',
        'checked_out_at' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id', 'booking_id');
    }
}
