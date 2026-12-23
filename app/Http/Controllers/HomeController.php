<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Restaurant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HomeController
{
    /**
     * The columns the restaurant table sorts by, keyed by the `sort` query
     * value. A leading "-" on the value reverses the column's usual order.
     *
     * @var array<string, array{label: string, descending: bool}>
     */
    public const SORTS = [
        'name' => ['label' => 'Place', 'descending' => false],
        'recent' => ['label' => 'Last', 'descending' => true],
        'popular' => ['label' => 'Orders', 'descending' => true],
    ];

    public function index(Request $request): View
    {
        $requested = (string) $request->string('sort');
        $sort = array_key_exists(ltrim($requested, '-'), self::SORTS) ? ltrim($requested, '-') : 'popular';
        $reversed = $requested === '-'.$sort;

        // There are only a handful of restaurants, so looking up each one's last order is cheap.
        $restaurants = Restaurant::withCount(['orders' => fn ($query) => $query->has('items')])
            ->with('menus.menuItems')
            ->get()
            ->each(fn (Restaurant $restaurant) => $restaurant->setRelation(
                'lastOrder',
                $restaurant->orders()->has('items')->mostRecentFirst()->first(),
            ));

        $descending = self::SORTS[$sort]['descending'] !== $reversed;
        $restaurants = $restaurants
            ->sortBy(fn (Restaurant $restaurant) => mb_strtolower($restaurant->name))
            ->sortBy(fn (Restaurant $restaurant) => match ($sort) {
                'name' => mb_strtolower($restaurant->name),
                'recent' => $this->lastOrderedTimestamp($restaurant),
                default => $restaurant->orders_count,
            }, descending: $descending)
            ->values();

        $yourOrders = Auth::check()
            ? Order::where('user_id', Auth::id())
                ->with('restaurant')
                ->withCount('items')
                ->mostRecentFirst()
                ->limit(5)
                ->get()
            : collect();

        return view('home', [
            'restaurants' => $restaurants,
            'yourOrders' => $yourOrders,
            'search' => Str::limit(trim((string) $request->string('q')), 100, ''),
            'sort' => $sort,
            'descending' => $descending,
            'reversed' => $reversed,
            'sorts' => self::SORTS,
        ]);
    }

    /**
     * When the restaurant was last ordered from. Undated past orders count as
     * older than any dated one, and no orders at all as older still.
     */
    private function lastOrderedTimestamp(Restaurant $restaurant): int
    {
        $lastOrder = $restaurant->lastOrder;

        return match (true) {
            $lastOrder === null => 0,
            $lastOrder->isUndated() => 1,
            default => ($lastOrder->ordered_at ?? $lastOrder->created_at)->getTimestamp(),
        };
    }
}
