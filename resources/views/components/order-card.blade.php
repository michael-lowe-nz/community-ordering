@props([
    'order',
    'href',
    'itemLimit' => 8,
])

@php
    $orderedAt = \App\Models\Order::inDisplayTimezone($order->ordered_at);
    $pizzaMetres = $order->display_pizza_metres;
    $items = $order->items;
    $shownItems = $items->take($itemLimit);
    $hiddenItemCount = $items->count() - $shownItems->count();
@endphp

<a
    href="{{ $href }}"
    {{ $attributes->class('block h-full rounded-xl border-2 border-zinc-900 bg-white p-4 transition hover:-translate-y-0.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-zinc-400') }}
>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0 flex-1">
            @if ($orderedAt)
                <p class="text-[0.68rem] font-bold uppercase tracking-widest text-zinc-500">{{ $orderedAt->format('D j M Y') }}</p>
            @endif
            <h2 class="font-bold leading-snug text-zinc-900">{{ $order->title }}</h2>
        </div>

        <ul class="flex max-w-[50%] flex-wrap justify-end gap-1" data-test="order-chips">
            @if ($order->participant_count > 0)
                <li class="order-chip" title="{{ $order->participant_count }} {{ Str::plural('person', $order->participant_count) }}">{{ $order->participant_count }} ppl</li>
            @endif
            @if ($order->display_dish_count)
                <li class="order-chip" data-test="dish-count">{{ $order->display_dish_count }} {{ Str::plural('dish', $order->dish_count == 1 ? 1 : 2) }}</li>
            @endif
            @if ($pizzaMetres)
                <li class="order-chip" data-test="pizza-metres">{{ $pizzaMetres }}m <span aria-hidden="true">🍕</span><span class="sr-only">pizza</span></li>
            @endif
        </ul>
    </div>

    <p class="mt-2 text-sm leading-relaxed text-zinc-600">
        @foreach ($shownItems as $item)
            <span><b class="font-semibold text-zinc-900">{{ $item->menuItem?->unit === \App\Models\MenuItem::UNIT_METRES ? $item->display_quantity.'m' : $item->display_quantity.'×' }}</b> {{ $item->name }}@if ($item->variant) ({{ $item->variant }})@endif@if (! $loop->last || $hiddenItemCount > 0)<span class="text-zinc-400">&nbsp;·</span>@endif</span>
        @endforeach
        @if ($hiddenItemCount > 0)
            <span class="whitespace-nowrap text-zinc-500">+{{ $hiddenItemCount }} more</span>
        @endif
    </p>

    @if ($order->notes)
        <p class="mt-2 line-clamp-2 text-xs text-zinc-500">{{ $order->notes }}</p>
    @endif

    @auth
        @if ($order->attendees || $order->attendee_notes)
            <p class="mt-1 line-clamp-2 text-xs text-zinc-500" data-test="attendees">
                @if ($order->attendees)<span class="font-semibold text-zinc-600">Who:</span> {{ implode(', ', $order->attendees) }}@endif
                @if ($order->attendee_notes) {{ $order->attendee_notes }}@endif
            </p>
        @endif
    @endauth
</a>
