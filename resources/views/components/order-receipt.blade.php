@props(['order'])

@php
    $orderedAt = \App\Models\Order::inDisplayTimezone($order->ordered_at);
    $pizzaMetres = $order->display_pizza_metres;
    $metresPerPerson = $pizzaMetres && $order->participant_count > 0
        ? rtrim(rtrim(number_format($order->pizza_metres / $order->participant_count, 2, '.', ''), '0'), '.')
        : null;
@endphp

<div {{ $attributes }}>
    <div class="receipt-header">
        @if ($orderedAt)
            <p class="receipt-eyebrow">{{ $orderedAt->format('D j M Y') }}</p>
        @endif
        <h2 class="receipt-title">{{ $order->title }}</h2>
        @if ($order->participant_count > 0 || $order->display_dish_count || $pizzaMetres)
            <ul class="receipt-stats" data-test="order-stats">
                @if ($order->participant_count > 0)
                    <li class="receipt-stat">
                        <p><span class="receipt-stat-value">{{ $order->participant_count }}</span> {{ Str::plural('person', $order->participant_count) }}</p>
                    </li>
                @endif
                @if ($order->display_dish_count)
                    <li class="receipt-stat" data-test="dish-count">
                        <p><span class="receipt-stat-value">{{ $order->display_dish_count }}</span> {{ Str::plural('dish', $order->dish_count == 1 ? 1 : 2) }}</p>
                        @if ($order->display_dishes_per_person)
                            <p class="receipt-stat-hint">{{ $order->display_dishes_per_person }} each</p>
                        @endif
                    </li>
                @endif
                @if ($pizzaMetres)
                    <li class="receipt-stat" data-test="pizza-metres">
                        <p><span class="receipt-stat-value">{{ $pizzaMetres }}m</span> pizza</p>
                        @if ($metresPerPerson)
                            <p class="receipt-stat-hint">{{ $metresPerPerson }}m each</p>
                        @endif
                    </li>
                @endif
            </ul>
        @endif

        @auth
            @if ($order->attendees || $order->attendee_notes)
                <p class="receipt-subtitle" data-test="attendees">
                    @if ($order->attendees)<span class="font-semibold text-slate-600">Who:</span> {{ implode(', ', $order->attendees) }}@endif
                    @if ($order->attendee_notes) {{ $order->attendee_notes }}@endif
                </p>
            @endif
        @endauth
    </div>

    <div>
        @forelse ($order->items as $item)
            <div class="receipt-item">
                <p class="receipt-value">{{ $item->quantity_label }}</p>
                <p class="receipt-label">{{ $item->name }}@if ($item->variant) <span class="text-slate-500">({{ $item->variant }})</span>@endif @if ($item->notes)<span class="text-slate-500">· {{ $item->notes }}</span>@endif</p>
            </div>
        @empty
            <p class="py-4 text-slate-500">No dishes yet.</p>
        @endforelse
    </div>

    {{ $slot }}
</div>
