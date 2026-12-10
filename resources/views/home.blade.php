<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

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

            @php
                $restaurantSearchData = $restaurants
                    ->map(function ($restaurant) {
                        $letter = mb_substr(trim($restaurant->name), 0, 1, 'UTF-8') ?: 'R';

                        return [
                            'id' => $restaurant->id,
                            'name' => $restaurant->name,
                            'location' => $restaurant->location,
                            'orders_count' => $restaurant->orders_count,
                                                        'avatar_letter' => strtoupper($letter),
                        ];
                    })
                    ->values()
                    ->all();
            @endphp

            <div class="mx-auto max-w-5xl px-4 pb-12 pt-14 sm:px-6 lg:px-8">
                <div class="flex min-h-[420px] flex-col items-center justify-center">
                    <h1 class="mb-8 text-center text-4xl font-semibold tracking-[-0.06em] text-zinc-900 sm:text-6xl">
                        find your favourite spots
                    </h1>

                    <div
                        x-data="{
                            query: '',
                            showAll: false,
                            restaurants: @js($restaurantSearchData),
                            filteredRestaurants() {
                                const search = this.query.trim().toLowerCase();

                                if (!search) {
                                    return this.showAll ? this.restaurants : this.restaurants.slice(0, 6);
                                }

                                return this.restaurants.filter((restaurant) => {
                                    const haystack = `${restaurant.name} ${restaurant.location}`.toLowerCase();
                                    return haystack.includes(search);
                                });
                            }
                        }"
                        class="w-full max-w-3xl"
                    >
                        <div class="rounded-[32px] border border-zinc-200 bg-white p-3">
                            <label for="restaurant-search" class="sr-only">Search for a spot</label>
                            <div class="flex items-center overflow-hidden rounded-full border border-zinc-200 bg-white shadow-inner shadow-zinc-100 transition focus-within:border-zinc-300 focus-within:ring-0">
                                <input
                                    id="restaurant-search"
                                    x-model.debounce.200ms="query"
                                    type="search"
                                    placeholder="Search for a spot"
                                    class="w-full appearance-none border-0 bg-transparent py-4 ps-6 pe-4 text-lg text-zinc-700 placeholder:text-zinc-400 focus:outline-none focus:ring-0"
                                >
                            </div>
                        </div>

                        @if ($yourOrders->isNotEmpty())
                            <section id="your-orders" class="mt-8" aria-labelledby="your-orders-heading">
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

                        <div class="mt-8 space-y-3">
                            <template x-for="restaurant in filteredRestaurants()" :key="restaurant.id">
                                <a
                                    :href="`{{ route('restaurants.view', ['restaurant' => ':id']) }}`.replace(':id', restaurant.id)"
                                    class="group block rounded-2xl border border-zinc-200 bg-white px-3 py-3 shadow-sm transition hover:border-harbour-300 hover:bg-harbour-50"
                                >
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <div
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-harbour-200 bg-harbour-100 text-sm font-semibold text-harbour-700"
                                                x-text="restaurant.avatar_letter"
                                            ></div>

                                            <div class="min-w-0">
                                                <div class="truncate text-base font-medium text-zinc-900" x-text="restaurant.name"></div>
                                                <div class="mt-0.5 truncate text-sm text-zinc-500" x-text="restaurant.location"></div>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-3">
                                            <span class="inline-flex items-center rounded-full bg-harbour-50 px-2.5 py-1 text-[11px] font-medium text-harbour-700" x-text="`${restaurant.orders_count} orders`"></span>
                                            <svg class="h-4 w-4 text-zinc-400 transition group-hover:text-harbour-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M7 17L17 7"></path>
                                                <path d="M7 7h10v10"></path>
                                            </svg>
                                        </div>
                                    </div>
                                </a>
                            </template>

                            <button
                                type="button"
                                x-show="!query.trim() && !showAll && restaurants.length > 6"
                                x-on:click="showAll = true"
                                class="w-full cursor-pointer rounded-xl py-2 text-sm font-medium text-zinc-500 transition hover:text-zinc-900"
                                x-text="`Show all ${restaurants.length} spots`"
                            ></button>

                            <div
                                x-show="filteredRestaurants().length === 0"
                                x-cloak
                                class="rounded-2xl border border-dashed border-zinc-300 bg-white/60 px-4 py-8 text-center text-sm text-zinc-500"
                            >
                                No restaurants match your search.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @stack('modals')
        @livewireScripts
    </body>
</html>