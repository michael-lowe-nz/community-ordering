<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\Restaurant;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class RestaurantView extends Component
{
    use WithPagination;

    public Restaurant $restaurant;

    /** Starts an order on load, for someone coming back from logging in to do that. */
    #[Url(except: false)]
    public bool $start = false;

    /** @var array<string, string> How past orders can be sorted, keyed by the `sort` query value. */
    public const SORTS = [
        'recent' => 'Newest first',
        'most_people' => 'Most people',
        'fewest_people' => 'Fewest people',
    ];

    /** How past orders are sorted; one of the SORTS keys. */
    #[Url(except: 'recent')]
    public string $sort = 'recent';

    public function updatedSort(): void
    {
        $this->resetPage();
    }

    /** Fewest people first, then most people first on the next tap. */
    public function sortByPeople(): void
    {
        $this->sort = $this->sort === 'fewest_people' ? 'most_people' : 'fewest_people';
        $this->resetPage();
    }

    /** @return LengthAwarePaginator<int, Order> */
    #[Computed]
    public function orders(): LengthAwarePaginator
    {
        $query = $this->restaurant->orders()
            ->has('items')
            ->with(['items.menuItem']);

        match (array_key_exists($this->sort, self::SORTS) ? $this->sort : 'recent') {
            'most_people' => $query->orderByDesc('participant_count'),
            'fewest_people' => $query->orderByRaw('participant_count = 0')->orderBy('participant_count'),
            default => null,
        };

        return $query->mostRecentFirst()->paginate(12);
    }

    public function render(): View
    {
        return view('livewire.restaurant-view');
    }
}
