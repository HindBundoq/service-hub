@props(['booking', 'showPayment' => true])
@php
    $paymentState = \App\Enums\PaymentState::from($booking->payment_state);
@endphp
<span class="booking-state">
    <span class="pill booking-status" style="--booking-state-color: {{ $booking->status_color }}">
        {{ $booking->status_label }}
    </span>
    @if ($showPayment)
        <span class="pill payment-state" style="--payment-state-color: {{ $paymentState->colorToken() }}">
            {{ $paymentState->label() }}
        </span>
    @endif
</span>
