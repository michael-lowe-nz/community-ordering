<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Restaurant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HomeController
{
    /** @var array<string, string> How the restaurant list can be sorted, keyed by the `sort` query value. */
    public const SORTS = [
        'popular' => 'Most ordered',
        'recent' => 'Last ordered',
        'name' => 'A to Z',
    ];

    public function index(Request $request): View
    {
        $sort = array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'popular';

        // There are only a handful of restaurants, so looking up each one's last order is cheap.
        $restaurants = Restaurant::withCount(['orders' => fn ($query) => $query->has('items')])
            ->orderBy('orders_count', 'desc')
            ->orderBy('name')
            ->get()
            ->each(fn (Restaurant $restaurant) => $restaurant->setRelation(
                'lastOrder',
                $restaurant->orders()->has('items')->mostRecentFirst()->first(),
            ));

        $restaurants = match ($sort) {
            'recent' => $restaurants->sortByDesc(fn (Restaurant $restaurant) => $restaurant->lastOrder?->ordered_at ?? $restaurant->lastOrder?->created_at)->values(),
            'name' => $restaurants->sortBy(fn (Restaurant $restaurant) => mb_strtolower($restaurant->name))->values(),
            default => $restaurants,
        };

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
            'sort' => $sort,
            'sorts' => self::SORTS,
        ]);
    }
}
