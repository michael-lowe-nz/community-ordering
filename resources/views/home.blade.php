<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <x-pwa-head />

        <title>{{ config('app.name') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="font-sans antialiased bg-harbour-50 text-zinc-900">
        <x-banner />

        <div class="min-h-screen bg-harbour-50">
            <x-navigation />

            <div class="mx-auto max-w-2xl px-4 pb-12 pt-8 sm:px-6">
                <div class="mb-4 flex items-baseline justify-between gap-3">
                    <h1 class="text-2xl font-bold text-zinc-900">Our spots</h1>

                    <form method="GET" action="{{ route('home') }}" class="flex items-center gap-1 text-sm text-zinc-500">
                        <label for="restaurant-sort">Sort:</label>
                        <select
                            id="restaurant-sort"
                            name="sort"
                            x-data
                            x-on:change="$el.form.submit()"
                            class="cursor-pointer border-0 bg-transparent py-1 pe-7 ps-1 text-sm font-semibold text-zinc-900 focus:ring-2 focus:ring-harbour-400"
                        >
                            @foreach ($sorts as $value => $label)
                                <option value="{{ $value }}" @selected($value === $sort)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <noscript><button type="submit" class="font-semibold text-harbour-700">Go</button></noscript>
                    </form>
                </div>

                @if ($restaurants->isEmpty())
                    <p class="rounded-2xl border border-dashed border-zinc-300 bg-white/60 px-4 py-8 text-center text-sm text-zinc-500">No restaurants yet.</p>
                @else
                    <ul class="space-y-3" data-test="restaurant-list">
                        @foreach ($restaurants as $restaurant)
                            <li>
                                <a
                                    href="{{ route('restaurants.view', $restaurant) }}"
                                    class="group flex flex-col gap-2 rounded-2xl border-[1.5px] border-zinc-900 bg-white p-4 transition hover:-translate-y-0.5 hover:bg-harbour-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-harbour-400"
                                >
                                    <span class="flex items-baseline justify-between gap-3">
                                        <span class="text-lg font-bold text-zinc-900">{{ $restaurant->name }}</span>
                                        <span class="shrink-0 text-xs text-zinc-500">{{ $restaurant->orders_count }} {{ Str::plural('order', $restaurant->orders_count) }}</span>
                                    </span>
                                    <span class="flex items-center justify-between gap-3 text-sm text-zinc-500">
                                        <span class="truncate">
                                            @if ($restaurant->lastOrder?->participant_count > 0)
                                                Last time: {{ $restaurant->lastOrder->participant_count }} {{ Str::plural('person', $restaurant->lastOrder->participant_count) }}
                                            @elseif ($restaurant->lastOrder)
                                                Last time: {{ $restaurant->lastOrder->title }}
                                            @else
                                                {{ $restaurant->location ?: 'No orders yet' }}
                                            @endif
                                        </span>
                                        <svg class="h-4 w-4 shrink-0 text-harbour-400 transition group-hover:text-harbour-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"></path></svg>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($yourOrders->isNotEmpty())
                    <section id="your-orders" class="mt-10" aria-labelledby="your-orders-heading">
                        <h2 id="your-orders-heading" class="mb-3 text-xs font-bold uppercase tracking-widest text-harbour-700">Your orders</h2>
                        <div class="space-y-3">
                            @foreach ($yourOrders as $yourOrder)
                                <a
                                    href="{{ $yourOrder->items_count > 0 ? route('orders.show', $yourOrder) : route('orders.build', $yourOrder) }}"
                                    class="flex items-center justify-between gap-3 rounded-2xl border border-zinc-200 bg-white px-3 py-3 transition hover:border-harbour-300 hover:bg-harbour-50"
                                >
                                    <div class="min-w-0">
                                        <div class="truncate text-base font-medium text-zinc-900">{{ $yourOrder->title }}</div>
                                        <div class="mt-0.5 truncate text-sm text-zinc-500">{{ $yourOrder->restaurant->name }} · {{ $yourOrder->items_count }} {{ Str::plural('dish', $yourOrder->items_count) }}</div>
                                    </div>
                                    <span class="shrink-0 rounded-full border border-zinc-200 px-2.5 py-1 text-[11px] font-medium text-zinc-600">
                                        {{ match (true) { $yourOrder->items_count === 0 => 'Empty', $yourOrder->isUndated() => 'Undated', default => \App\Models\Order::inDisplayTimezone($yourOrder->ordered_at ?? $yourOrder->created_at)?->format('j M') } }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
        </div>

        @stack('modals')
        @livewireScripts
    </body>
</html>