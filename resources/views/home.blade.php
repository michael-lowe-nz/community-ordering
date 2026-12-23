<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <x-pwa-head />

        <title>{{ config('app.name') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=ibm-plex-mono:400,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="font-sans antialiased bg-ink-50 text-zinc-900">
        <x-banner />

        <div class="min-h-screen bg-ink-50">
            <x-navigation />

            <div
                class="mx-auto max-w-2xl px-4 pb-12 pt-8 sm:px-6"
                x-data="{
                    search: @js($search),
                    places: @js($restaurants->map(fn ($restaurant) => [
                        'id' => $restaurant->id,
                        'text' => trim($restaurant->name.' '.$restaurant->location),
                        'dishes' => $restaurant->menus->flatMap->menuItems->pluck('name')->unique()->values(),
                    ])),
                    get term() { return this.search.trim().toLowerCase(); },
                    find(id) { return this.places.find((place) => place.id === id); },
                    named(id) { return this.find(id).text.toLowerCase().includes(this.term); },
                    dish(id) { return this.term && ! this.named(id) ? this.find(id).dishes.find((name) => name.toLowerCase().includes(this.term)) : undefined; },
                    matches(id) { return this.named(id) || Boolean(this.dish(id)); },
                }"
            >
                <h1 class="text-2xl font-semibold text-zinc-900">What we ordered</h1>

                @if ($restaurants->isEmpty())
                    <p class="mt-6 border-t border-zinc-200 py-8 text-zinc-500">No restaurants yet.</p>
                @else
                    {{-- The headings are this form's buttons, so sorting keeps what you searched for. --}}
                    <form method="GET" action="{{ route('home') }}">
                        <label for="restaurant-search" class="sr-only">Find a place or dish</label>
                        <input
                            id="restaurant-search"
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            x-model="search"
                            x-on:keydown.enter.prevent
                            placeholder="Find a place or dish"
                            autocomplete="off"
                            class="mt-3 block h-12 w-full border-0 border-b-2 border-ink-900 bg-transparent px-0 text-base placeholder:text-zinc-500 focus:border-ink-900 focus:ring-0"
                        >

                        <table class="mt-2 w-full table-fixed text-left" data-test="restaurant-list">
                            <thead>
                                <tr>
                                    @foreach ($sorts as $value => $column)
                                        @php($active = $value === $sort)
                                        <th
                                            scope="col"
                                            @if ($active) aria-sort="{{ $descending ? 'descending' : 'ascending' }}" @endif
                                            class="{{ match ($value) { 'recent' => 'w-24', 'popular' => 'w-20 text-right', default => '' } }}"
                                        >
                                            <button type="submit" name="sort" value="{{ $active && ! $reversed ? '-' : '' }}{{ $value }}" class="sort-heading" aria-pressed="{{ $active ? 'true' : 'false' }}">{{ $column['label'] }}{{ $active ? ($descending ? ' ↓' : ' ↑') : '' }}</button>
                                        </th>
                                    @endforeach
                                    <th scope="col" class="w-12"><span class="sr-only">New order</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($restaurants as $restaurant)
                                    @php($lastOrder = $restaurant->lastOrder)
                                    @php($lastOrderedAt = $lastOrder && ! $lastOrder->isUndated() ? \App\Models\Order::inDisplayTimezone($lastOrder->ordered_at ?? $lastOrder->created_at) : null)
                                    <tr x-show="matches({{ $restaurant->id }})" class="border-t border-zinc-200">
                                        <th scope="row" class="font-normal">
                                            <a href="{{ route('restaurants.view', $restaurant) }}" class="flex min-h-16 flex-col justify-center py-2 pe-3 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-ink-400">
                                                <span class="font-semibold leading-snug">{{ $restaurant->name }}</span>
                                                @if ($restaurant->location)
                                                    <span x-show="! dish({{ $restaurant->id }})" class="text-sm text-zinc-500">{{ $restaurant->location }}</span>
                                                @endif
                                                <span x-show="dish({{ $restaurant->id }})" x-cloak class="text-sm"><span class="marker ms-0" x-text="dish({{ $restaurant->id }})"></span></span>
                                            </a>
                                        </th>
                                        <td class="whitespace-nowrap text-sm text-zinc-500">
                                            @if ($lastOrderedAt)
                                                {{ $lastOrderedAt->format($lastOrderedAt->isSameYear(\App\Models\Order::inDisplayTimezone(now())) ? 'j M' : 'M Y') }}
                                            @elseif ($lastOrder)
                                                Undated
                                            @endif
                                        </td>
                                        <td class="text-right font-semibold">{{ $restaurant->orders_count }}</td>
                                        <td>
                                            @auth
                                                <button type="submit" form="new-order" formaction="{{ route('restaurants.orders.store', $restaurant) }}" aria-label="New order at {{ $restaurant->name }}" class="ms-auto flex h-11 w-11 cursor-pointer items-center justify-end hover:text-zinc-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink-400">
                                                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 3v14M3 10h14"></path></svg>
                                                </button>
                                            @else
                                                <a href="{{ route('restaurants.start', $restaurant) }}" aria-label="New order at {{ $restaurant->name }}" class="ms-auto flex h-11 w-11 items-center justify-end hover:text-zinc-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink-400">
                                                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 3v14M3 10h14"></path></svg>
                                                </a>
                                            @endauth
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <p x-show="! places.some((place) => matches(place.id))" x-cloak class="border-t border-zinc-200 py-6 text-zinc-500">Nothing here called that.</p>
                    </form>

                    @auth
                        {{-- What each row's + submits; it can't sit inside the search form. --}}
                        <form id="new-order" method="POST">@csrf</form>
                    @endauth
                @endif

                @if ($yourOrders->isNotEmpty())
                    <section id="your-orders" class="mt-10" aria-labelledby="your-orders-heading">
                        <h2 id="your-orders-heading" class="mb-2 font-semibold">Your orders</h2>
                        <div class="border-b border-zinc-200">
                            @foreach ($yourOrders as $yourOrder)
                                <div class="flex items-center gap-3 border-t border-zinc-200">
                                    <a
                                        href="{{ $yourOrder->items_count > 0 ? route('orders.show', $yourOrder) : route('orders.build', $yourOrder) }}"
                                        class="flex min-w-0 flex-1 items-center justify-between gap-3 py-3 hover:underline"
                                    >
                                        <div class="min-w-0">
                                            <div class="truncate font-semibold">{{ $yourOrder->title }}</div>
                                            <div class="mt-0.5 truncate text-sm text-zinc-500">{{ $yourOrder->restaurant->name }} · {{ $yourOrder->items_count }} {{ Str::plural('dish', $yourOrder->items_count) }}</div>
                                        </div>
                                        <span class="shrink-0 text-sm text-zinc-500">
                                            {{ match (true) { $yourOrder->items_count === 0 => 'Empty', $yourOrder->isUndated() => 'Undated', default => \App\Models\Order::inDisplayTimezone($yourOrder->ordered_at ?? $yourOrder->created_at)?->format('j M') } }}
                                        </span>
                                    </a>
                                    @if ($yourOrder->items_count === 0)
                                        <form method="POST" action="{{ route('orders.discard', $yourOrder) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" aria-label="Delete empty order {{ $yourOrder->title }}" class="h-11 cursor-pointer text-sm text-red-600 underline underline-offset-4 hover:no-underline">Delete</button>
                                        </form>
                                    @endif
                                </div>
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