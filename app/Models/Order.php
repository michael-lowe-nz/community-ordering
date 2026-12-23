<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /** @var array<string, string> What an order can be marked as afterwards, keyed by the stored verdict. */
    public const VERDICTS = [
        'not_enough' => 'not enough',
        'just_right' => 'just right',
        'too_much' => 'too much',
    ];

    protected $fillable = [
        'restaurant_id',
        'user_id',
        'content',
        'participant_count',
        'notes',
        'ordered_at',
        'verdict',
        'verdict_captured_at',
        'attendees',
        'attendee_notes',
        'history_position',
    ];

    protected $casts = [
        'participant_count' => 'integer',
        'ordered_at' => 'datetime',
        'verdict_captured_at' => 'datetime',
        'attendees' => 'array',
        'history_position' => 'integer',
    ];

    /**
     * Get the restaurant that owns this order.
     */
    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    /**
     * Get the user who created this order.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the order items for this order.
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Get the menu items in this order through many-to-many relationship.
     */
    public function menuItems(): BelongsToMany
    {
        return $this->belongsToMany(MenuItem::class, 'menu_item_order')
            ->withPivot('quantity', 'price', 'special_requests')
            ->withTimestamps();
    }

    /**
     * Metres of pizza in the order: the summed quantity of every line whose
     * dish is sold by the metre.
     */
    public function getPizzaMetresAttribute(): float
    {
        return (float) $this->items
            ->filter(fn (OrderItem $item): bool => $item->menuItem?->unit === MenuItem::UNIT_METRES)
            ->sum('quantity');
    }

    /**
     * Metres of pizza without trailing zeros (2, 2.5, 1.75), or null when the
     * order has none.
     */
    public function getDisplayPizzaMetresAttribute(): ?string
    {
        $metres = $this->pizza_metres;

        return $metres > 0 ? self::trimNumber($metres) : null;
    }

    /**
     * Dishes in the order: the summed quantity of every line not sold by the
     * metre (pizza is counted separately, in metres).
     */
    public function getDishCountAttribute(): float
    {
        return (float) $this->items
            ->reject(fn (OrderItem $item): bool => $item->menuItem?->unit === MenuItem::UNIT_METRES)
            ->sum('quantity');
    }

    /**
     * Dishes without trailing zeros (9, 2.5), or null when the order has none.
     */
    public function getDisplayDishCountAttribute(): ?string
    {
        return $this->dish_count > 0 ? self::trimNumber($this->dish_count) : null;
    }

    /**
     * Dishes per person, rounded to one decimal place (1.5), or null when the
     * party size or dish count isn't known.
     */
    public function getDisplayDishesPerPersonAttribute(): ?string
    {
        if ($this->dish_count <= 0 || $this->participant_count <= 0) {
            return null;
        }

        return self::trimNumber(round($this->dish_count / $this->participant_count, 1));
    }

    /**
     * A number without trailing zeros (2, 2.5, 1.75).
     */
    private static function trimNumber(float $number): string
    {
        return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
    }

    /**
     * Whether there was enough, in words ("just right"), or null when nobody
     * has said yet.
     */
    public function getVerdictLabelAttribute(): ?string
    {
        return self::VERDICTS[$this->verdict] ?? null;
    }

    /**
     * Get the formatted creation time.
     */
    public function getFormattedCreatedAtAttribute(): string
    {
        return $this->created_at->diffForHumans();
    }

    /** Get the short formatted date of creation time. */
    public function getShortFormattedCreatedAtAttribute(): string
    {
        return self::inDisplayTimezone($this->created_at)->format('d M j, Y');
    }

    /**
     * A stored (UTC) time in the timezone the group orders in.
     */
    public static function inDisplayTimezone(?\DateTimeInterface $time): ?Carbon
    {
        return $time ? Carbon::instance($time)->setTimezone(config('app.display_timezone')) : null;
    }

    public static function defaultTitle(?\DateTimeInterface $date = null): string
    {
        $now = self::inDisplayTimezone($date ?? now());

        $period = match (true) {
            $now->hour >= 22 || $now->hour < 5 => 'night',
            $now->hour < 12 => 'morning',
            $now->hour < 15 => 'lunch',
            $now->hour < 19 => 'afternoon',
            default => 'night',
        };

        return $now->translatedFormat('l').' '.$period;
    }

    /**
     * Whether this is a past order with no known date, placed in its
     * restaurant's history by position instead.
     */
    public function isUndated(): bool
    {
        return $this->history_position !== null;
    }

    /**
     * Newest first: dated orders by when they were ordered, then undated past
     * orders by their place in the history.
     *
     * @param  Builder<Order>  $query
     */
    public function scopeMostRecentFirst(Builder $query): void
    {
        $query->orderByRaw('history_position is not null')
            ->orderByRaw('coalesce(ordered_at, created_at) desc')
            ->orderByDesc('history_position')
            ->orderByDesc('id');
    }

    /**
     * The title shown when the order has none: the day and time of day it was
     * ordered (e.g. "Tuesday night"), or "Past order" when that isn't known.
     */
    public function getFallbackTitleAttribute(): string
    {
        return $this->isUndated() ? 'Past order' : self::defaultTitle($this->ordered_at ?? $this->created_at);
    }

    /**
     * Get the order title, falling back to the day and time of day it was ordered
     * (e.g. "Tuesday night").
     */
    public function getTitleAttribute(): string
    {
        $content = trim((string) ($this->content ?? ''));

        return $content !== '' ? $content : $this->fallback_title;
    }

    /**
     * The order as plain text, for pasting into a message or reading out when
     * phoning it through.
     */
    public function toPlainText(): string
    {
        $heading = $this->title.' · '.$this->restaurant->name;
        if ($this->participant_count > 0) {
            $heading .= ' · '.$this->participant_count.' '.Str::plural('person', $this->participant_count);
        }

        $lines = $this->items->map(function (OrderItem $item): string {
            $name = $item->variant ? "{$item->name} ({$item->variant})" : $item->name;

            return "{$name} x {$item->display_quantity}";
        });

        $notes = trim((string) $this->notes);

        return collect([$heading, '', ...$lines, ...($notes !== '' ? ['', $notes] : [])])->implode("\n");
    }
}
