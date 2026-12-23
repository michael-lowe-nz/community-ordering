@props([
    'order',
    'href',
    'itemLimit' => 8,
])

{{--
    A past order as a table row that opens in place: how many it was for, how
    much there was, and what it was. Closed it sums up the dishes; open it lists
    every one, with ways to reuse the order or see it in full.
--}}

@php
    $orderedAt = \App\Models\Order::inDisplayTimezone($order->ordered_at);
    $detailsId = 'order-'.$order->id.'-details';
    $summaryItems = $order->items->take($itemLimit);
    $hiddenItemCount = $order->items->count() - $summaryItems->count();
@endphp

<tr x-data="{ open: false }" {{ $attributes->class('border-t border-slate-200 align-top') }} data-test="order-row">
    <td class="py-3 font-semibold">
        @if ($order->participant_count > 0)
            {{ $order->participant_count }}<span class="sr-only"> {{ Str::plural('person', $order->participant_count) }}</span>
        @endif
    </td>
    <td class="py-3 pe-2">
        @if ($order->display_pizza_metres)
            <span class="block font-semibold" data-test="pizza-metres">{{ $order->display_pizza_metres }}m<span class="sr-only"> pizza</span></span>
        @endif
        @if ($order->display_dish_count)
            <span class="{{ $order->display_pizza_metres ? 'text-sm text-zinc-500' : 'font-semibold' }} block" data-test="dish-count">{{ $order->display_dish_count }} {{ Str::plural('dish', $order->dish_count == 1 ? 1 : 2) }}</span>
        @endif
    </td>
    <td class="py-3">
        <button
            type="button"
            x-on:click="open = !open"
            x-bind:aria-expanded="open.toString()"
            aria-expanded="false"
            aria-controls="{{ $detailsId }}"
            class="block w-full cursor-pointer text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-ink-400"
        >
            @if ($orderedAt)
                <span class="block text-sm text-zinc-500">{{ $orderedAt->format('D j M Y') }}</span>
            @endif
            <span class="block font-semibold leading-snug [overflow-wrap:anywhere]">{{ $order->title }}</span>
            <span x-show="!open" class="mt-1 line-clamp-2 text-sm leading-relaxed text-zinc-500">
                {{ $summaryItems->map(fn ($item) => $item->variant ? "{$item->name} ({$item->variant})" : $item->name)->implode(', ') }}@if ($hiddenItemCount > 0), +{{ $hiddenItemCount }} more @endif
            </span>
            @if ($order->verdict_label)
                <span class="mt-1 block text-sm"><span class="marker">{{ $order->verdict_label }}</span></span>
            @endif
        </button>

        <div id="{{ $detailsId }}" x-show="open" x-cloak class="mt-3 flex flex-col gap-3">
            <ul class="flex flex-col gap-1 text-sm">
                @foreach ($order->items as $item)
                    <li class="grid grid-cols-[3.5rem_minmax(0,1fr)] gap-2">
                        <b class="font-semibold text-zinc-900">{{ $item->quantity_label }}</b>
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
                        <button type="submit" class="flex h-11 w-full cursor-pointer items-center justify-center border-[1.5px] border-ink-900 text-sm font-semibold transition hover:bg-ink-100">Reuse</button>
                    </form>
                @else
                    <a href="{{ route('orders.reuse', $order) }}" class="flex h-11 flex-1 items-center justify-center border-[1.5px] border-ink-900 text-sm font-semibold transition hover:bg-ink-100">Reuse</a>
                @endauth
                <a href="{{ $href }}" class="flex h-11 flex-1 items-center justify-center bg-ink-600 text-sm font-semibold text-white transition hover:bg-ink-800">Full order</a>
            </div>
        </div>
    </td>
</tr>
