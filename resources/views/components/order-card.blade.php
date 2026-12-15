@props([
    'order',
    'href',
    'itemLimit' => 8,
])

{{--
    A past order that opens in place: collapsed it shows the date, title, chips
    and a short summary; open it lists every dish, the notes, and ways to reuse
    the order or see it in full.
--}}

@php
    $orderedAt = \App\Models\Order::inDisplayTimezone($order->ordered_at);
    $pizzaMetres = $order->display_pizza_metres;
    $quantityLabel = fn ($item) => $item->menuItem?->unit === \App\Models\MenuItem::UNIT_METRES ? $item->display_quantity.'m' : $item->display_quantity.'×';
    $detailsId = 'order-'.$order->id.'-details';
    $summaryItems = $order->items->take($itemLimit);
    $hiddenItemCount = $order->items->count() - $summaryItems->count();
@endphp

<article
    x-data="{ open: false }"
    {{ $attributes->class('rounded-xl border-2 border-zinc-900 bg-white') }}
    data-test="order-card"
>
    <button
        type="button"
        x-on:click="open = !open"
        x-bind:aria-expanded="open.toString()"
        aria-expanded="false"
        aria-controls="{{ $detailsId }}"
        class="block w-full cursor-pointer rounded-xl p-4 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-zinc-400"
    >
        <span class="flex items-start justify-between gap-3">
            <span class="min-w-0 flex-1">
                @if ($orderedAt)
                    <span class="block text-[0.68rem] font-bold uppercase tracking-widest text-zinc-500">{{ $orderedAt->format('D j M Y') }}</span>
                @endif
                <span class="block font-bold leading-snug text-zinc-900">{{ $order->title }}</span>
            </span>

            <span class="flex max-w-[55%] items-start gap-2">
                <ul class="flex flex-wrap justify-end gap-1" data-test="order-chips">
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
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-zinc-500 transition" x-bind:class="open && 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"></path></svg>
            </span>
        </span>

        <span x-show="!open" class="mt-2 line-clamp-2 block text-sm leading-relaxed text-zinc-600">
            @foreach ($summaryItems as $item)
                <b class="font-semibold text-zinc-900">{{ $quantityLabel($item) }}</b> {{ $item->name }}@if ($item->variant) ({{ $item->variant }})@endif@if (! $loop->last || $hiddenItemCount > 0)<span class="text-zinc-400">&nbsp;·</span>@endif
            @endforeach
            @if ($hiddenItemCount > 0)
                <span class="whitespace-nowrap text-zinc-500">+{{ $hiddenItemCount }} more</span>
            @endif
        </span>
    </button>

    <div id="{{ $detailsId }}" x-show="open" x-cloak class="flex flex-col gap-3 px-4 pb-4">
        <ul class="flex flex-col gap-1 text-sm">
            @foreach ($order->items as $item)
                <li class="grid grid-cols-[3.5rem_minmax(0,1fr)] gap-2">
                    <b class="font-semibold text-zinc-900">{{ $quantityLabel($item) }}</b>
                    <span class="text-zinc-700">{{ $item->name }}@if ($item->variant) <span class="text-zinc-500">({{ $item->variant }})</span>@endif</span>
                </li>
            @endforeach
        </ul>

        @if ($order->notes)
            <p class="text-sm text-zinc-600">{{ $order->notes }}</p>
        @endif

        @auth
            @if ($order->attendees || $order->attendee_notes)
                <p class="text-xs text-zinc-500" data-test="attendees">
                    @if ($order->attendees)<span class="font-semibold text-zinc-600">Who:</span> {{ implode(', ', $order->attendees) }}@endif
                    @if ($order->attendee_notes) {{ $order->attendee_notes }}@endif
                </p>
            @endif
        @endauth

        <div class="flex gap-2">
            @auth
                <form method="POST" action="{{ route('orders.duplicate', $order) }}" class="flex-1">
                    @csrf
                    <button type="submit" class="flex h-11 w-full cursor-pointer items-center justify-center rounded-lg border-[1.5px] border-harbour-600 text-sm font-semibold text-harbour-700 transition hover:bg-harbour-50">Reuse</button>
                </form>
            @else
                <a href="{{ route('orders.reuse', $order) }}" class="flex h-11 flex-1 items-center justify-center rounded-lg border-[1.5px] border-harbour-600 text-sm font-semibold text-harbour-700 transition hover:bg-harbour-50">Reuse</a>
            @endauth
            <a href="{{ $href }}" class="flex h-11 flex-1 items-center justify-center rounded-lg bg-harbour-600 text-sm font-semibold text-white transition hover:bg-harbour-700">Full order &rsaquo;</a>
        </div>
    </div>
</article>
