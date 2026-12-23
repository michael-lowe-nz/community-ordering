<div class="mx-auto max-w-md space-y-6 px-4 py-8 sm:px-6">
    <a href="{{ route('restaurants.view', $order->restaurant) }}" class="inline-flex min-h-11 items-center text-sm text-zinc-500 hover:text-zinc-900">&lsaquo; {{ $order->restaurant->name }}</a>

    @if ($saved)
        <p class="rounded-lg bg-ink-100 px-3 py-2 text-sm" role="status">Saved. Copy it to send to the group, or read it out when you call it through.</p>
    @endif

    <x-order-receipt :order="$order">
        @if (! $this->canEdit && ($order->verdict_label || $order->notes))
            <div class="pt-4">
                @if ($order->verdict_label)
                    <p class="text-lg font-semibold"><span class="marker">{{ $order->verdict_label }}</span></p>
                @endif
                @if ($order->notes)
                    <p class="mt-1">{{ $order->notes }}</p>
                @endif
            </div>
        @endif
    </x-order-receipt>

    @if ($this->canEdit)
        <div class="space-y-4 border-t-2 border-ink-900 pt-4">
            <div
                x-data="{
                    people: @js($people),
                    timer: null,
                    set(value) {
                        const count = parseInt(value, 10);
                        this.people = count > 0 ? Math.min(99, count) : null;
                        clearTimeout(this.timer);
                        this.timer = setTimeout(() => $wire.savePeople(this.people), 400);
                    },
                }"
                class="flex items-center justify-between gap-3"
            >
                <label for="order-people" class="font-semibold">How many people?</label>
                <div class="flex items-center">
                    <button type="button" x-on:click="set((people || 1) - 1)" class="h-11 w-11 cursor-pointer border-[1.5px] border-ink-900 text-lg font-semibold" aria-label="Fewer people">−</button>
                    <input
                        id="order-people"
                        type="text"
                        inputmode="numeric"
                        maxlength="2"
                        placeholder="?"
                        x-bind:value="people"
                        x-on:change="set($event.target.value); $event.target.value = people ?? ''"
                        class="h-11 w-14 border-0 bg-transparent p-0 text-center text-lg font-semibold placeholder:text-zinc-500 focus:ring-2 focus:ring-ink-400"
                    >
                    <button type="button" x-on:click="set((people || 0) + 1)" class="h-11 w-11 cursor-pointer border-[1.5px] border-ink-900 text-lg font-semibold" aria-label="More people">+</button>
                </div>
            </div>
            @error('people') <p class="text-sm">{{ $message }}</p> @enderror

            <div>
                <p id="order-enough" class="font-semibold">Was it enough?</p>
                <div role="group" aria-labelledby="order-enough" class="mt-2 grid grid-cols-3 border-[1.5px] border-ink-900">
                    @foreach (\App\Models\Order::VERDICTS as $value => $label)
                        <button
                            type="button"
                            wire:click="saveVerdict('{{ $value }}')"
                            aria-pressed="{{ $order->verdict === $value ? 'true' : 'false' }}"
                            class="{{ $order->verdict === $value ? 'bg-marker font-semibold text-on-marker' : 'hover:bg-ink-100' }} h-11 cursor-pointer text-sm"
                        >{{ $label }}</button>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    @if ($this->canEdit)
        <form wire:submit="saveNotes" class="space-y-2">
            <label for="order-notes" class="block font-semibold">Notes</label>
            <textarea
                id="order-notes"
                wire:model="notes"
                rows="3"
                placeholder="Dietary needs, pickup time, who's paying…"
                class="block w-full rounded-lg border-zinc-300 bg-white text-base text-zinc-900 focus:border-zinc-500 focus:ring-zinc-300 sm:text-sm"
            ></textarea>
            @error('notes') <p class="text-sm text-zinc-900">{{ $message }}</p> @enderror
            <div class="flex items-center gap-3">
                <button type="submit" class="inline-flex cursor-pointer items-center justify-center rounded-lg border-[1.5px] border-ink-900 bg-white px-3 py-2 text-sm font-semibold text-zinc-800 transition hover:bg-ink-100">Save notes</button>
                <x-action-message on="notes-saved" />
                <span wire:loading wire:target="saveNotes" class="text-sm text-zinc-500">Saving…</span>
            </div>
        </form>
    @endif

    <div
        x-data="{
            copied: '',
            async copy(text, what) {
                await navigator.clipboard.writeText(text);
                this.copied = what;
                setTimeout(() => this.copied = '', 2000);
            },
            async share() {
                const url = @js(route('orders.show', $order));
                if (navigator.share) {
                    try { await navigator.share({ title: @js($order->title), url }); } catch (e) {}
                    return;
                }
                this.copy(url, 'link');
            },
        }"
        class="grid grid-cols-2 gap-3"
    >
        <button type="button" x-on:click="copy(@js($order->toPlainText()), 'text')" class="inline-flex cursor-pointer items-center justify-center rounded-lg border-[1.5px] border-ink-900 bg-white px-4 py-3 text-sm font-semibold text-zinc-800 transition hover:bg-ink-100">
            <span x-text="copied === 'text' ? 'Copied' : 'Copy as text'">Copy as text</span>
        </button>
        <button type="button" x-on:click="share()" class="inline-flex cursor-pointer items-center justify-center rounded-lg border-[1.5px] border-ink-900 bg-white px-4 py-3 text-sm font-semibold text-zinc-800 transition hover:bg-ink-100">
            <span x-text="copied === 'link' ? 'Link copied' : 'Share link'">Share link</span>
        </button>
    </div>

    <div class="flex flex-wrap gap-3">
        @auth
            @if ($this->canEdit)
                <a href="{{ route('orders.build', $order) }}" class="inline-flex flex-1 items-center justify-center rounded-lg bg-ink-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-ink-700 focus:outline-none focus:ring-2 focus:ring-ink-400 focus:ring-offset-2">Edit order</a>
            @endif
            <form method="POST" action="{{ route('orders.duplicate', $order) }}" class="flex flex-1" @if ($reuse) x-data x-init="$el.submit()" @endif>
                @csrf
                <button type="submit" class="{{ $this->canEdit ? 'border-[1.5px] border-ink-900 bg-white text-zinc-800 hover:bg-ink-100' : 'bg-ink-600 text-white hover:bg-ink-700' }} inline-flex w-full cursor-pointer items-center justify-center rounded-lg px-4 py-3 text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-ink-400 focus:ring-offset-2">Reuse this order</button>
            </form>
        @else
            <a href="{{ route('orders.reuse', $order) }}" class="inline-flex flex-1 items-center justify-center rounded-lg bg-ink-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-ink-700">Log in to reuse this order</a>
        @endauth
    </div>

    @if ($this->canEdit)
        <div x-data="{ asking: false }" class="flex min-h-11 flex-wrap items-center gap-x-2 text-sm" data-test="delete-order">
            <button type="button" x-show="! asking" x-on:click="asking = true; $nextTick(() => $refs.keep.focus())" class="h-11 cursor-pointer text-red-600 underline underline-offset-4 hover:no-underline">Delete order</button>
            <span x-show="asking" x-cloak class="me-auto">Delete for good?</span>
            <button type="button" x-show="asking" x-cloak x-ref="keep" x-on:click="asking = false" class="h-11 cursor-pointer px-2 font-semibold underline-offset-4 hover:underline">Keep it</button>
            <button type="button" x-show="asking" x-cloak wire:click="delete" wire:loading.attr="disabled" class="h-11 cursor-pointer bg-red-600 px-4 font-semibold text-white hover:bg-red-700">Delete</button>
        </div>
    @endif
</div>
