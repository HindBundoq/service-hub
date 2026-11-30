<?php

namespace App\Services;

use Illuminate\Support\Collection;

class BookingStatusChart
{
    public static function fromCounts(Collection $counts): array
    {
        $groups = [
            ['بانتظار التأكيد أو الدفع', '#D29800', ['pending', 'approved', 'awaiting_payment']],
            ['حجوزات جارية', '#2457C5', ['confirmed', 'paid', 'on_the_way', 'arrived', 'in_progress']],
            ['مكتملة', '#0B6B52', ['completed']],
            ['اعتراضات واستردادات', '#7C3AED', ['objection_pending', 'refunded']],
            ['ملغاة أو مغلقة', '#646C78', ['cancelled', 'rejected', 'expired', 'closed']],
        ];
        $chart = ['labels' => [], 'values' => [], 'colors' => []];

        foreach ($groups as [$label, $color, $statuses]) {
            $total = (int) $counts->only($statuses)->sum();
            if ($total > 0) {
                $chart['labels'][] = $label;
                $chart['values'][] = $total;
                $chart['colors'][] = $color;
            }
        }

        return $chart;
    }
}
