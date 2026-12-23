<div class="mx-auto max-w-2xl px-4 pb-10 pt-4 sm:px-6">

    {{-- Header --}}
    <header class="mb-6">
        <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center text-sm text-zinc-500 hover:text-zinc-900">&lsaquo; What we ordered</a>

        <h1 class="text-2xl font-semibold text-zinc-900">
            {{ $restaurant->name }}
            @if ($restaurant->cuisine_type || $restaurant->location)
                <span class="ml-2 text-base font-normal text-zinc-500">
                    {{ implode(' · ', array_filter([$restaurant->cuisine_type, $restaurant->location])) }}
                </span>
            @endif
        </h1>

        <div class="mt-4">
            @auth
                @php($lastOrder = $this->lastOrder)
                <div
                    x-data="{ open: @js($start) }"
                    x-on:keydown.escape.window="open = false"
                >
                    <button type="button" x-on:click="open = true" class="flex min-h-12 w-full cursor-pointer items-center justify-between gap-3 bg-ink-600 px-4 text-left font-semibold text-white transition hover:bg-ink-800 focus:outline-none focus:ring-2 focus:ring-ink-400">
                        <span>Start an order</span>
                        <span aria-hidden="true">&rsaquo;</span>
                    </button>

                    {{-- Start sheet: start blank or from your last order here. --}}
                    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center sm:items-center" role="dialog" aria-modal="true" aria-labelledby="start-sheet-title">
                        <div class="absolute inset-0 bg-zinc-900/30" x-on:click="open = false"></div>

                        <div class="relative w-full max-w-md rounded-t-2xl border-t-2 border-zinc-900 bg-white p-5 sm:rounded-2xl sm:border-2">
                            <div class="flex items-center justify-between">
                                <h2 id="start-sheet-title" class="text-lg font-bold text-zinc-900">Start an order</h2>
                                <button type="button" x-on:click="open = false" class="cursor-pointer rounded-md px-2 py-1 text-sm text-zinc-500 hover:text-zinc-900">Close</button>
                            </div>

                            <div class="mt-3 divide-y divide-zinc-100">
                                <form method="POST" action="{{ route('restaurants.orders.store', $restaurant) }}">
                                    @csrf
                                    <button type="submit" class="flex w-full cursor-pointer items-center justify-between gap-3 py-3 text-left">
                                        <span>
                                            <span class="block text-sm font-semibold text-zinc-900">Blank order</span>
                                            <span class="block text-xs text-zinc-500">Pick dishes from the menu</span>
                                        </span>
                                        <span class="text-zinc-400" aria-hidden="true">›</span>
                                    </button>
                                </form>

                                @if ($lastOrder)
                                    <form method="POST" action="{{ route('orders.duplicate', $lastOrder) }}">
                                        @csrf
                                        <button type="submit" class="flex w-full cursor-pointer items-center justify-between gap-3 py-3 text-left">
                                            <span>
                                                <span class="block text-sm font-semibold text-zinc-900">Your last order here</span>
                                                <span class="block text-xs text-zinc-500">{{ $lastOrder->title }} · {{ $lastOrder->items_count }} {{ Str::plural('dish', $lastOrder->items_count) }}</span>
                                            </span>
                                            <span class="text-zinc-400" aria-hidden="true">›</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <a href="{{ route('restaurants.start', $restaurant) }}" class="flex min-h-12 w-full items-center justify-between gap-3 bg-ink-600 px-4 font-semibold text-white transition hover:bg-ink-800">
                    <span>Log in to start an order</span>
                    <span aria-hidden="true">&rsaquo;</span>
                </a>
            @endauth
        </div>
    </header>

    {{-- Orders --}}
    @if ($this->orders->isEmpty())
        <p class="py-8 text-zinc-500">No orders found.</p>
    @else
        <table class="w-full table-fixed text-left">
            <caption class="sr-only">Past orders at {{ $restaurant->name }}</caption>
            <thead>
                <tr>
                    <th scope="col" class="w-14 sm:w-20"><button type="button" wire:click="sortByPeople" class="sort-heading" aria-pressed="{{ $sort === 'recent' ? 'false' : 'true' }}" aria-label="For, sort by number of people">For{{ match ($sort) { 'fewest_people' => ' ↑', 'most_people' => ' ↓', default => '' } }}</button></th>
                    <th scope="col" class="w-24 text-sm font-normal sm:w-32">How much</th>
                    <th scope="col">
                        <span class="flex items-center justify-between gap-3">
                            <button type="button" wire:click="$set('sort', 'recent')" class="sort-heading" aria-pressed="{{ $sort === 'recent' ? 'true' : 'false' }}" aria-label="Order, sort by newest">Order{{ $sort === 'recent' ? ' ↓' : '' }}</button>
                            <span class="text-sm font-normal text-zinc-500">{{ $this->orders->total() }}<span class="sr-only"> {{ Str::plural('order', $this->orders->total()) }}</span></span>
                        </span>
                    </th>
                </tr>
            </thead>
            <tbody>
                @foreach ($this->orders as $order)
                    <x-order-row wire:key="order-{{ $order->id }}" :order="$order" :href="route('orders.show', $order)" />
                @endforeach
            </tbody>
        </table>

        @if ($this->orders->hasPages())
            <div class="pt-4">{{ $this->orders->links() }}</div>
        @endif
    @endif

</div>
