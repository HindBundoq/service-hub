<?php

namespace App\Enums;

enum PaymentState: string
{
    case Unpaid = 'unpaid';
    case DepositPaid = 'deposit_paid';
    case Paid = 'paid';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'غير مدفوع',
            self::DepositPaid => 'مدفوع جزئياً',
            self::Paid => 'مدفوع',
            self::PartiallyRefunded => 'مسترد جزئياً',
            self::Refunded => 'مسترد',
        };
    }

    public function colorToken(): string
    {
        return match ($this) {
            self::Unpaid => 'var(--payment-status-unpaid)',
            self::DepositPaid => 'var(--payment-status-deposit)',
            self::Paid => 'var(--payment-status-paid)',
            self::PartiallyRefunded, self::Refunded => 'var(--payment-status-refunded)',
        };
    }
}
