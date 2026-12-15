<div class="mx-auto max-w-2xl px-4 pb-10 pt-8 sm:px-6">

    {{-- Header --}}
    <header class="mb-6">
        <a href="{{ route('home') }}" class="mb-2 inline-block text-sm font-semibold text-harbour-700 hover:underline">&lsaquo; All spots</a>

        <h1 class="text-2xl font-bold text-zinc-900">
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
                    x-data="{ open: @js($start), people: {{ $lastOrder?->participant_count ?: 4 }} }"
                    x-on:keydown.escape.window="open = false"
                >
                    <button type="button" x-on:click="open = true" class="flex min-h-11 w-full cursor-pointer items-center justify-between gap-3 rounded-xl bg-harbour-100 px-4 text-left text-sm text-harbour-950 transition hover:bg-harbour-200 focus:outline-none focus:ring-2 focus:ring-harbour-400">
                        <span>Start an order</span>
                        <span class="text-sm font-semibold text-harbour-700" aria-hidden="true">&rsaquo;</span>
                    </button>

                    {{-- Start sheet: pick a head count, then start blank or from your last order here. --}}
                    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center sm:items-center" role="dialog" aria-modal="true" aria-labelledby="start-sheet-title">
                        <div class="absolute inset-0 bg-zinc-900/30" x-on:click="open = false"></div>

                        <div class="relative w-full max-w-md rounded-t-2xl border-t-2 border-zinc-900 bg-white p-5 sm:rounded-2xl sm:border-2">
                            <div class="flex items-center justify-between">
                                <h2 id="start-sheet-title" class="text-lg font-bold text-zinc-900">Start an order</h2>
                                <button type="button" x-on:click="open = false" class="cursor-pointer rounded-md px-2 py-1 text-sm text-zinc-500 hover:text-zinc-900">Close</button>
                            </div>

                            <div class="mt-3 flex items-center justify-between rounded-lg border border-zinc-200 px-3 py-2">
                                <span class="text-sm text-zinc-600">How many people?</span>
                                <div class="flex items-center gap-2" role="group" aria-label="Number of people">
                                    <button type="button" x-on:click="people = Math.max(1, people - 1)" class="h-8 w-8 cursor-pointer rounded-full bg-zinc-100 font-bold" aria-label="Fewer people">−</button>
                                    <span class="w-8 text-center font-bold" x-text="people">{{ $lastOrder?->participant_count ?: 4 }}</span>
                                    <button type="button" x-on:click="people = Math.min(99, people + 1)" class="h-8 w-8 cursor-pointer rounded-full bg-zinc-100 font-bold" aria-label="More people">+</button>
                                </div>
                            </div>

                            <div class="mt-3 divide-y divide-zinc-100">
                                <form method="POST" action="{{ route('restaurants.orders.store', $restaurant) }}">
                                    @csrf
                                    <input type="hidden" name="participant_count" x-bind:value="people">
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
                                        <input type="hidden" name="participant_count" x-bind:value="people">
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
                <a href="{{ route('restaurants.start', $restaurant) }}" class="flex min-h-11 w-full items-center justify-between gap-3 rounded-xl bg-harbour-100 px-4 text-sm text-harbour-950 transition hover:bg-harbour-200">
                    <span>Log in to start an order</span>
                    <span class="font-semibold text-harbour-700" aria-hidden="true">&rsaquo;</span>
                </a>
            @endauth
        </div>
    </header>

    {{-- Orders --}}
    <div class="mb-3 flex items-center justify-between gap-3 text-sm text-zinc-500">
        <div class="flex items-center gap-1">
            <label for="order-sort">Sort:</label>
            <select id="order-sort" wire:model.live="sort" class="cursor-pointer border-0 bg-transparent py-1 pe-7 ps-1 text-sm font-semibold text-zinc-900 focus:ring-2 focus:ring-harbour-400">
                @foreach (\App\Livewire\RestaurantView::SORTS as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <span>{{ $this->orders->total() }} {{ $this->orders->total() === 1 ? 'order' : 'orders' }}</span>
    </div>

    @if ($this->orders->isEmpty())
        <p class="py-8 text-center text-sm text-zinc-500">No orders found.</p>
    @else
        <div class="flex flex-col gap-3">
            @foreach ($this->orders as $order)
                <x-order-card wire:key="order-{{ $order->id }}" :order="$order" :href="route('orders.show', $order)" />
            @endforeach
        </div>

        @if ($this->orders->hasPages())
            <div class="pt-4">{{ $this->orders->links() }}</div>
        @endif
    @endif

</div>
