<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class Review extends Model
{
    protected $table = 'reviews';

    protected $primaryKey = 'review_id';

    protected $fillable = [
        'booking_id',
        'unit_id',
        'user_id',
        'rating',
        'service_rating',
        'accommodation_rating',
        'environment_rating',
        'comment',
    ];

    protected $casts = [
        'rating' => 'integer',
        'service_rating' => 'integer',
        'accommodation_rating' => 'integer',
        'environment_rating' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Review $review): void {
            $ratingFields = [
                'rating' => 'The rating',
                'service_rating' => 'The service rating',
                'accommodation_rating' => 'The accommodation rating',
                'environment_rating' => 'The environment rating',
            ];

            foreach ($ratingFields as $field => $label) {
                $value = $review->getAttributes()[$field] ?? null;

                if ($field !== 'rating' && $value === null) {
                    continue;
                }

                $rating = filter_var($value, FILTER_VALIDATE_INT);

                if ($rating === false || $rating < 1 || $rating > 5) {
                    throw ValidationException::withMessages([
                        $field => $label.' must be between 1 and 5.',
                    ]);
                }
            }
        });
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id', 'booking_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id', 'unit_id');
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function displayGuestName(): string
    {
        $userName = trim(($this->guest?->first_name ?? '').' '.($this->guest?->last_name ?? ''));

        return $userName !== '' ? $userName : ($this->booking?->displayGuestName() ?? 'Guest');
    }
}
