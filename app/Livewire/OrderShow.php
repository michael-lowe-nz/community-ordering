<?php

namespace App\Livewire;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class OrderShow extends Component
{
    public Order $order;

    public string $notes = '';

    /** How many people the order was for, or null when nobody has said yet. */
    public ?int $people = null;

    /** Set when arriving from the builder's Done button. */
    #[Url(except: false)]
    public bool $saved = false;

    /** Set when a guest logged in to reuse this order: the page makes the copy straight away. */
    #[Url(except: false)]
    public bool $reuse = false;

    public function mount(Order $order): void
    {
        $this->order = $order->load(['restaurant', 'items.menuItem']);
        $this->notes = (string) $order->notes;
        $this->people = $order->participant_count ?: null;
    }

    #[Computed]
    public function canEdit(): bool
    {
        return Auth::check() && Gate::allows('update', $this->order);
    }

    public function saveNotes(): void
    {
        Gate::authorize('update', $this->order);

        $validated = $this->validate(['notes' => ['nullable', 'string', 'max:2000']]);

        $this->order->update(['notes' => trim((string) $validated['notes']) ?: null]);
        $this->notes = (string) $this->order->notes;
        $this->dispatch('notes-saved');
    }

    public function savePeople(?int $people): void
    {
        Gate::authorize('update', $this->order);

        $this->people = $people;
        $this->validate(['people' => ['nullable', 'integer', 'min:1', 'max:99']]);

        $this->order->update(['participant_count' => $this->people ?? 0]);
    }

    /** Record whether there was enough; choosing the same answer again clears it. */
    public function saveVerdict(string $verdict): void
    {
        Gate::authorize('update', $this->order);
        abort_unless(array_key_exists($verdict, Order::VERDICTS), 422);

        $cleared = $this->order->verdict === $verdict;

        $this->order->update([
            'verdict' => $cleared ? 'pending' : $verdict,
            'verdict_captured_at' => $cleared ? null : now(),
        ]);
    }

    /** Delete the order and its dishes for good; the menu they came from is left alone. */
    public function delete(): void
    {
        Gate::authorize('update', $this->order);

        $restaurant = $this->order->restaurant;
        $this->order->delete();

        $this->redirectRoute('restaurants.view', $restaurant);
    }

    public function render(): View
    {
        return view('livewire.order-show');
    }
}
