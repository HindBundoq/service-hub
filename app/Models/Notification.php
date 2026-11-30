<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'title',
        'message',
        'type',
        'is_read',
        'booking_id',
        'instant_request_id',
    ];

    public function requestUrl(): ?string
    {
        if ($this->booking_id !== null) {
            $booking = Booking::query()->select(['id', 'booking_type'])->find($this->booking_id);

            return $booking?->booking_type === 'instant'
                ? route('instant.booking', $booking)
                : route('customer.bookings.show', $this->booking_id);
        }

        if ($this->instant_request_id === null) {
            return null;
        }

        $booking = Booking::query()
            ->whereIn('instant_offer_id', InstantOffer::query()
                ->where('instant_request_id', $this->instant_request_id)
                ->where('status', 'accepted')
                ->select('id'))
            ->first();

        return $booking
            ? route('instant.booking', $booking)
            : route('instant.search', $this->instant_request_id);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
