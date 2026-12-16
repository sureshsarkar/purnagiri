@props(['type' => 'booking', 'value'])
@php
    $map = [
        'booking' => ['registered' => 'bg-amber-100 text-amber-800', 'confirmed' => 'bg-green-100 text-green-800', 'cancelled' => 'bg-red-100 text-red-800', 'completed' => 'bg-blue-100 text-blue-800'],
        'payment' => ['pending' => 'bg-amber-100 text-amber-800', 'partial' => 'bg-orange-100 text-orange-800', 'paid' => 'bg-green-100 text-green-800', 'refunded' => 'bg-stone-200 text-stone-700'],
    ];
    $labels = config($type === 'booking' ? 'yatra.booking_statuses' : 'yatra.payment_statuses');
@endphp
<span {{ $attributes->merge(['class' => 'badge '.($map[$type][$value] ?? 'bg-stone-100 text-stone-700')]) }}>{{ $labels[$value] ?? $value }}</span>
