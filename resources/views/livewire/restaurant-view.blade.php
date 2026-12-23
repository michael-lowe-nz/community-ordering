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
                {{-- Coming back from logging in starts the order straight away, once: going back here doesn't start another. --}}
                <form method="POST" action="{{ route('restaurants.orders.store', $restaurant) }}" @if ($start) x-data x-init="history.replaceState(null, '', location.pathname); $el.submit()" @endif>
                    @csrf
                    <button type="submit" class="flex min-h-12 w-full cursor-pointer items-center justify-between gap-3 bg-ink-600 px-4 text-left font-semibold text-white transition hover:bg-ink-800 focus:outline-none focus:ring-2 focus:ring-ink-400">
                        <span>Start an order</span>
                        <span aria-hidden="true">&rsaquo;</span>
                    </button>
                </form>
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
