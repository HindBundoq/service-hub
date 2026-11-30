<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\PaymentState;
use App\Models\RecurringAvailability;
use App\Models\RefundRequest;
use App\Models\Review;
use App\Models\VendorService;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    public const SCHEDULE_TIMEZONE = 'Asia/Amman';

    public const SLOT_STEP_MINUTES = 30;

    protected $hidden = ['arrival_code_hash', 'arrival_code_encrypted', 'arrival_code_failed_attempts', 'arrival_code_locked_until'];

    public function evidence(): HasMany
    {
        return $this->hasMany(BookingEvidence::class);
    }

    public function scopeBlockingSlot(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->where(function ($bookings) {
            $bookings->whereIn('status', [
                BookingStatus::Pending->value,
                BookingStatus::Confirmed->value,
                BookingStatus::OnTheWay->value,
                BookingStatus::InProgress->value,
                BookingStatus::Completed->value,
            ])->where(fn ($confirmed) => $confirmed->where('status', '!=', BookingStatus::Confirmed->value)
                ->orWhereHas('payment')
                ->orWhereNull('payment_deadline')
                ->orWhere('payment_deadline', '>', now()));
        });
    }

    public function scopeOverlappingInterval(\Illuminate\Database\Eloquent\Builder $query, \Carbon\CarbonInterface $start, \Carbon\CarbonInterface $end): void
    {
        if ($query->getModel()->getConnection()->getDriverName() === 'sqlite') {
            $query->whereDate('booking_date', '>=', $start->copy()->subDay()->toDateString())
                ->whereDate('booking_date', '<=', $end->toDateString())
                ->whereRaw("datetime(date(booking_date) || ' ' || start_time) < ?", [$end->toDateTimeString()])
                ->whereRaw("datetime((CASE WHEN booking_type = 'instant' AND end_time <= start_time
                    THEN date(booking_date, '+1 day') ELSE date(booking_date) END) || ' ' || end_time) > ?", [$start->toDateTimeString()]);

            return;
        }

        $query->whereBetween('booking_date', [$start->copy()->subDay()->toDateString(), $end->toDateString()])
            ->whereRaw('TIMESTAMP(booking_date, start_time) < ?', [$end->toDateTimeString()])
            ->whereRaw("TIMESTAMP(CASE WHEN booking_type = 'instant' AND end_time <= start_time
                THEN DATE_ADD(booking_date, INTERVAL 1 DAY) ELSE booking_date END, end_time) > ?", [$start->toDateTimeString()]);
    }

    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'customer_id',
        'vendor_service_id',
        'availability_id',
        'booking_date',
        'start_time',
        'end_time',
        'service_name',
        'service_description',
        'original_price',
        'status',
        'approved_at',
        'payment_deadline',
        'completed_at',
        'objection_deadline',
        'cancelled_at',
        'cancelled_by',
        'cancellation_penalty',
        'cancellation_refund_amount',
        'cancellation_platform_share',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'approved_at' => 'datetime',
        'payment_deadline' => 'datetime',
        'customer_completed_at' => 'datetime',
        'vendor_completed_at' => 'datetime',
        'completed_at' => 'datetime',
        'objection_deadline' => 'datetime',
        'cancelled_at' => 'datetime',
        'expected_arrival_at' => 'datetime',
        'departed_at' => 'datetime',
        'arrived_at' => 'datetime',
        'arrival_verified_at' => 'datetime',
        'arrival_code_expires_at' => 'datetime',
        'arrival_code_locked_until' => 'datetime',
        'original_price' => 'decimal:3',
        'agreed_price' => 'decimal:3',
        'started_at' => 'datetime',
        'settled_at' => 'datetime',
    ];

    // Store the calendar date consistently, including on SQLite (which has no native DATE type).
    public function setBookingDateAttribute($value): void
    {
        $this->attributes['booking_date'] = $value === null ? null : $this->asDateTime($value)->toDateString();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function acceptsCompletionConfirmation(): bool
    {
        return $this->booking_type !== 'instant' && in_array($this->status, [
            BookingStatus::Confirmed->value,
            BookingStatus::InProgress->value,
        ], true)
            && $this->payment?->status === 'paid'
            && $this->booking_date?->copy()->shiftTimezone(self::SCHEDULE_TIMEZONE)->setTimeFromTimeString($this->end_time)->lte(now());
    }

    public function scheduledStart(): ?\Illuminate\Support\Carbon
    {
        return $this->booking_date?->copy()->shiftTimezone(self::SCHEDULE_TIMEZONE)->setTimeFromTimeString($this->start_time);
    }

    public function acceptsCustomerAcknowledgment(): bool
    {
        return $this->booking_type !== 'instant' && ! $this->customer_completed_at
            && ($this->acceptsCompletionConfirmation()
                || ($this->status === BookingStatus::Completed->value && $this->vendor_completed_at
                    && $this->payment?->status === 'paid' && $this->refundRequest?->status !== 'pending'));
    }

    public function canBeCancelled(): bool
    {
        if ($this->booking_type === 'instant' || ! in_array($this->status, [
            BookingStatus::Pending->value,
            BookingStatus::Confirmed->value,
        ], true)
            || $this->customer_completed_at || $this->vendor_completed_at || ! $this->scheduledStart()?->isFuture()) {
            return false;
        }

        if ($this->payment?->status !== 'paid') {
            return true;
        }

        $paidAt = $this->payment->paid_at ?? $this->payment->created_at;

        return $paidAt !== null && now()->lte($paidAt->copy()->addHours(2));
    }

    public function vendorService(): BelongsTo
    {
        return $this->belongsTo(VendorService::class, 'vendor_service_id');
    }

    public function availability(): BelongsTo
    {
        return $this->belongsTo(RecurringAvailability::class, 'availability_id');
    }

    public function cancelledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'booking_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return BookingStatus::from($this->status)->label();
    }

    public function getStatusColorAttribute(): string
    {
        return BookingStatus::from($this->status)->colorToken();
    }

    public function getPaymentStateAttribute(): string
    {
        $payment = $this->payment;
        if (! $payment) {
            return PaymentState::Unpaid->value;
        }

        if (in_array($payment->status, ['refunded', 'partially_refunded'], true)) {
            return PaymentState::from($payment->status)->value;
        }

        $amountDue = (float) ($payment->amount ?: $this->agreed_price ?: $this->original_price);
        $amountPaid = (float) ($payment->paid_amount ?? ($payment->status === 'paid' ? $amountDue : 0));
        if ($amountPaid <= 0) {
            return PaymentState::Unpaid->value;
        }

        return ($amountPaid < $amountDue ? PaymentState::DepositPaid : PaymentState::Paid)->value;
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class, 'booking_id');
    }

    public function refundRequest(): HasOne
    {
        return $this->hasOne(RefundRequest::class, 'booking_id')->where('case_type', 'objection');
    }

    public function cases(): HasMany
    {
        return $this->hasMany(RefundRequest::class, 'booking_id');
    }

    public function pendingCases(): HasMany
    {
        return $this->cases()->where('status', 'pending');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'booking_id');
    }

    // Readable number shown to users instead of the raw id, e.g. BK-2611-0007
    public function getReferenceAttribute(): string
    {
        return 'BK-' . $this->created_at?->format('ym') . '-' . str_pad($this->id, 4, '0', STR_PAD_LEFT);
    }
}
