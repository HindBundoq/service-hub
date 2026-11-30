<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case OnTheWay = 'on_the_way';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Rejected = 'rejected';
    case Refunded = 'refunded';
    case Disputed = 'disputed';

    public static function values(): array
    {
        return array_map(fn (self $status) => $status->value, self::cases());
    }

    public static function activeValues(): array
    {
        return [
            self::Pending->value,
            self::Confirmed->value,
            self::OnTheWay->value,
            self::InProgress->value,
        ];
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'قيد الانتظار',
            self::Confirmed => 'مؤكد',
            self::OnTheWay => 'الفني في الطريق',
            self::InProgress => 'قيد التنفيذ',
            self::Completed => 'مكتمل',
            self::Cancelled => 'ملغي',
            self::Rejected => 'مرفوض',
            self::Refunded => 'مسترد',
            self::Disputed => 'اعتراض قيد المراجعة',
        };
    }

    public function colorToken(): string
    {
        return match ($this) {
            self::Pending => 'var(--booking-status-pending)',
            self::Confirmed => 'var(--booking-status-confirmed)',
            self::OnTheWay => 'var(--booking-status-on-the-way)',
            self::InProgress => 'var(--booking-status-in-progress)',
            self::Completed => 'var(--booking-status-completed)',
            self::Cancelled => 'var(--booking-status-cancelled)',
            self::Rejected => 'var(--booking-status-rejected)',
            self::Refunded => 'var(--booking-status-refunded)',
            self::Disputed => 'var(--booking-status-disputed)',
        };
    }
}
