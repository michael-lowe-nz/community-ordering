<?php

namespace App\Console\Commands;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Imports past orders, and the dishes they use, from a JSON file so the data
 * never has to live in the codebase.
 *
 * Restaurants are matched by name (or an alias), dishes by name across the
 * restaurant's menus, and orders that were already imported are skipped, so
 * the same file can be run more than once. With --replace, a matched
 * restaurant's existing menus and orders are deleted first, so the file
 * becomes its complete history.
 */
class ImportOrderNotes extends Command
{
    /**
     * @var string
     */
    protected $signature = 'orders:import
        {source : Path to the JSON file, or - to read it from standard input}
        {--dry-run : Show what would change without saving anything}
        {--replace : Delete the existing menus and orders of each restaurant in the file before importing}
        {--user= : Email of the user that orders without their own user belong to}';

    /**
     * @var string
     */
    protected $description = 'Import past orders and their menu items from a JSON file';

    /**
     * Menu item fields the file may set.
     */
    private const MENU_ITEM_FIELDS = ['description', 'price', 'section', 'tags', 'variants', 'unit', 'unit_step', 'unit_start'];

    public function handle(): int
    {
        $data = $this->readSource((string) $this->argument('source'));
        if ($data === null) {
            return self::FAILURE;
        }

        $validator = Validator::make($data, $this->rules());
        if ($validator->fails()) {
            $this->error('The file is not valid:');
            foreach ($validator->errors()->all() as $message) {
                $this->line("  - {$message}");
            }

            return self::FAILURE;
        }

        $user = null;
        if ($email = $this->option('user')) {
            $user = User::where('email', $email)->first();
            if (! $user) {
                $this->error("No user has the email {$email}.");

                return self::FAILURE;
            }
        }

        $isDryRun = (bool) $this->option('dry-run');

        DB::beginTransaction();

        try {
            // The raw data, not validated(): validated() rebuilds lists field by
            // field and can reorder entries that leave out an optional field.
            foreach (array_values($data['restaurants']) as $restaurantData) {
                $this->importRestaurant($restaurantData, $user, (bool) $this->option('replace'));
            }
        } catch (Throwable $exception) {
            DB::rollBack();

            if (! $exception instanceof RuntimeException) {
                throw $exception;
            }

            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($isDryRun) {
            DB::rollBack();
            $this->warn('Dry run: nothing was saved.');
        } else {
            DB::commit();
            $this->info('Import complete.');
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readSource(string $source): ?array
    {
        $contents = $source === '-' ? stream_get_contents(STDIN) : (is_file($source) ? file_get_contents($source) : false);

        if ($contents === false) {
            $this->error("Could not read {$source}.");

            return null;
        }

        $data = json_decode($contents, true);
        if (! is_array($data)) {
            $this->error('The file is not valid JSON: '.json_last_error_msg());

            return null;
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        $menuItemRules = collect(MenuItem::validationRules())
            ->only(self::MENU_ITEM_FIELDS)
            ->merge(['tags.*' => 'string|max:50', 'variants.*' => 'string|max:100'])
            ->mapWithKeys(fn (string $rule, string $field): array => ["restaurants.*.menu.items.*.{$field}" => $rule])
            ->all();

        return [
            'restaurants' => 'required|array|min:1',
            'restaurants.*.name' => 'required|string|max:255',
            'restaurants.*.also_known_as' => 'nullable|array',
            'restaurants.*.also_known_as.*' => 'string|max:255',
            'restaurants.*.menu' => 'nullable|array',
            'restaurants.*.menu.name' => 'nullable|string|max:255',
            'restaurants.*.menu.items' => 'nullable|array',
            'restaurants.*.menu.items.*.name' => 'required|string|max:255',
            ...$menuItemRules,
            'restaurants.*.orders' => 'nullable|array',
            'restaurants.*.orders.*.title' => 'nullable|string|max:255',
            'restaurants.*.orders.*.ordered_at' => 'nullable|date',
            'restaurants.*.orders.*.created_at' => 'nullable|date',
            'restaurants.*.orders.*.user' => 'nullable|email|exists:users,email',
            'restaurants.*.orders.*.participant_count' => 'nullable|integer|min:0',
            'restaurants.*.orders.*.attendees' => 'nullable|array',
            'restaurants.*.orders.*.attendees.*' => 'string|max:100',
            'restaurants.*.orders.*.attendee_notes' => 'nullable|string|max:1000',
            'restaurants.*.orders.*.verdict' => 'nullable|in:pending,not_enough,just_right,too_much',
            'restaurants.*.orders.*.notes' => 'nullable|string|max:1000',
            'restaurants.*.orders.*.items' => 'present|array',
            'restaurants.*.orders.*.items.*.dish' => 'required|string|max:255',
            'restaurants.*.orders.*.items.*.quantity' => 'required|numeric|gt:0',
            'restaurants.*.orders.*.items.*.variant' => 'nullable|string|max:100',
            'restaurants.*.orders.*.items.*.notes' => 'nullable|string|max:1000',
        ];
    }

    /**
     * @param  array{name: string, also_known_as?: list<string>|null, menu?: array{name?: string|null, items?: list<array<string, mixed>>|null}|null, orders?: list<array<string, mixed>>|null}  $data
     */
    private function importRestaurant(array $data, ?User $user, bool $shouldReplace): void
    {
        $restaurant = $this->findOrCreateRestaurant($data['name'], $data['also_known_as'] ?? []);
        $isNewRestaurant = $restaurant->wasRecentlyCreated;

        if ($shouldReplace && ! $isNewRestaurant) {
            $this->line(sprintf(
                '%s: deleting %d existing orders and %d menu items',
                $restaurant->name,
                $restaurant->orders()->count(),
                MenuItem::whereIn('menu_id', $restaurant->menus()->select('id'))->count(),
            ));
            $restaurant->orders()->delete();
            $restaurant->menus()->delete();
        }

        [$menuItemsCreated, $menuItemsUpdated] = $this->importMenuItems($restaurant, $data['menu'] ?? []);
        [$ordersCreated, $ordersSkipped] = $this->importOrders($restaurant, $data['orders'] ?? [], $user);

        $this->line(sprintf(
            '%s (%s): %d menu items created, %d updated; %d orders created, %d already imported',
            $restaurant->name,
            $isNewRestaurant ? 'new' : 'existing',
            $menuItemsCreated,
            $menuItemsUpdated,
            $ordersCreated,
            $ordersSkipped,
        ));
    }

    /**
     * @param  list<string>  $aliases
     */
    private function findOrCreateRestaurant(string $name, array $aliases): Restaurant
    {
        $names = collect([$name, ...$aliases])->map(fn (string $candidate): string => mb_strtolower(trim($candidate)));

        return Restaurant::query()
            ->whereIn(DB::raw('LOWER(name)'), $names->all())
            ->orderBy('id')
            ->first()
            ?? Restaurant::create(['name' => trim($name), 'google_place_id' => 'import:'.Str::slug($name)]);
    }

    /**
     * Creates dishes the restaurant doesn't have yet and brings existing ones in
     * line with the file.
     *
     * @param  array{name?: string|null, items?: list<array<string, mixed>>|null}  $menuData
     * @return array{int, int} Dishes created and updated.
     */
    private function importMenuItems(Restaurant $restaurant, array $menuData): array
    {
        $created = 0;
        $updated = 0;
        $menu = null;

        foreach ($menuData['items'] ?? [] as $itemData) {
            $attributes = array_intersect_key($itemData, array_flip(self::MENU_ITEM_FIELDS));
            $existing = $this->restaurantMenuItems($restaurant)->get(mb_strtolower(trim($itemData['name'])));

            if ($existing) {
                $existing->fill($attributes);
                if ($existing->isDirty()) {
                    $existing->save();
                    $updated++;
                }

                continue;
            }

            $menu ??= $this->menuForNewItems($restaurant, $menuData['name'] ?? 'Main Menu');

            $menu->menuItems()->create($attributes + [
                'name' => trim($itemData['name']),
                'order_index' => ($menu->menuItems()->max('order_index') ?? -1) + 1,
                'is_available' => true,
            ]);
            $created++;
        }

        return [$created, $updated];
    }

    /**
     * The menu named in the file, else the restaurant's first menu, else a new
     * menu with that name.
     */
    private function menuForNewItems(Restaurant $restaurant, string $name): Menu
    {
        return $restaurant->menus()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first()
            ?? $restaurant->menus()->orderBy('id')->first()
            ?? $restaurant->menus()->create(['name' => $name, 'menu_type' => 'manual', 'is_active' => true]);
    }

    /**
     * @param  list<array<string, mixed>>  $ordersData
     * @return array{int, int} Orders created and skipped as already imported.
     */
    private function importOrders(Restaurant $restaurant, array $ordersData, ?User $user): array
    {
        $menuItems = $this->restaurantMenuItems($restaurant);

        $existingSignatures = $restaurant->orders()->with('items')->get()
            ->map(fn (Order $order): string => $this->orderSignature(
                $order->only(['content', 'participant_count', 'notes', 'attendee_notes', 'attendees', 'verdict']),
                $order->items->map(fn ($item): array => $item->only(['menu_item_id', 'variant', 'quantity', 'notes']))->all(),
            ))
            ->countBy()
            ->all();

        $created = 0;
        $skipped = 0;
        $users = User::whereIn('email', collect($ordersData)->pluck('user')->filter()->unique())->get()->keyBy('email');
        $undatedCreatedAt = $this->undatedOrdersStartAt($restaurant, $ordersData);

        foreach (array_values($ordersData) as $index => $orderData) {
            $attributes = [
                'content' => $this->nullIfBlank($orderData['title'] ?? null),
                'participant_count' => (int) ($orderData['participant_count'] ?? 0),
                'notes' => $this->nullIfBlank($orderData['notes'] ?? null),
                'attendee_notes' => $this->nullIfBlank($orderData['attendee_notes'] ?? null),
                'attendees' => ($orderData['attendees'] ?? []) ?: null,
                'verdict' => $orderData['verdict'] ?? 'pending',
            ];

            $lines = collect($orderData['items'])->values()->map(fn (array $line, int $position): array => [
                'menu_item_id' => $this->resolveMenuItem($restaurant, $menuItems, $line, $index)->id,
                'variant' => $this->resolveVariant($menuItems->get(mb_strtolower(trim($line['dish']))), $line, $index),
                'quantity' => round((float) $line['quantity'], 2),
                'notes' => $this->nullIfBlank($line['notes'] ?? null),
                'position' => $position,
            ]);

            $signature = $this->orderSignature($attributes, $lines->all());
            if (($existingSignatures[$signature] ?? 0) > 0) {
                $existingSignatures[$signature]--;
                $skipped++;

                continue;
            }

            $orderedAt = $this->parseTime($orderData['ordered_at'] ?? null);
            $order = new Order($attributes + [
                'restaurant_id' => $restaurant->id,
                'user_id' => isset($orderData['user']) ? $users[$orderData['user']]->id : $user?->id,
                'ordered_at' => $orderedAt,
            ]);
            $createdAt = $this->parseTime($orderData['created_at'] ?? null) ?? $orderedAt;
            if (! $createdAt) {
                $createdAt = $undatedCreatedAt->copy();
                $undatedCreatedAt->addMinute();
            }
            $order->created_at = $order->updated_at = $createdAt;
            $order->save();
            $order->items()->createMany($lines->all());
            $created++;
        }

        return [$created, $skipped];
    }

    /**
     * Where orders with no date start, one minute apart in the file's order:
     * just before the restaurant's earliest dated order, so they read as its
     * oldest history rather than as new orders.
     *
     * @param  list<array<string, mixed>>  $ordersData
     */
    private function undatedOrdersStartAt(Restaurant $restaurant, array $ordersData): Carbon
    {
        $datedTimes = collect($ordersData)
            ->map(fn (array $orderData): ?Carbon => $this->parseTime($orderData['created_at'] ?? null) ?? $this->parseTime($orderData['ordered_at'] ?? null))
            ->filter();

        $existingEarliest = $restaurant->orders()->min(DB::raw('COALESCE(ordered_at, created_at)'));
        if ($existingEarliest) {
            $datedTimes->push(Carbon::parse($existingEarliest));
        }

        $undatedCount = collect($ordersData)->filter(fn (array $orderData): bool => empty($orderData['created_at']) && empty($orderData['ordered_at']))->count();

        return ($datedTimes->min() ?? now())->copy()->subMinutes($undatedCount);
    }

    /**
     * A time from the file in the app's timezone. Times without an offset are
     * read as the group's local time.
     */
    private function parseTime(?string $value): ?Carbon
    {
        return $value === null || trim($value) === ''
            ? null
            : Carbon::parse($value, config('app.display_timezone'))->setTimezone(config('app.timezone'));
    }

    /**
     * The restaurant's dishes across all its menus, keyed by lower-cased name.
     *
     * @return Collection<string, MenuItem>
     */
    private function restaurantMenuItems(Restaurant $restaurant): Collection
    {
        return MenuItem::query()
            ->whereIn('menu_id', $restaurant->menus()->select('id'))
            ->orderBy('id')
            ->get()
            ->unique(fn (MenuItem $item): string => mb_strtolower($item->name))
            ->keyBy(fn (MenuItem $item): string => mb_strtolower($item->name));
    }

    /**
     * @param  Collection<string, MenuItem>  $menuItems
     * @param  array{dish: string}  $line
     */
    private function resolveMenuItem(Restaurant $restaurant, Collection $menuItems, array $line, int $orderIndex): MenuItem
    {
        return $menuItems->get(mb_strtolower(trim($line['dish'])))
            ?? throw new RuntimeException(sprintf(
                '%s order #%d: "%s" is not on the menu. Add it to the menu items in the file.',
                $restaurant->name,
                $orderIndex + 1,
                $line['dish'],
            ));
    }

    /**
     * The variant as the menu spells it. A dish with listed variants only
     * accepts one of those.
     *
     * @param  array{dish: string, variant?: string|null}  $line
     */
    private function resolveVariant(MenuItem $menuItem, array $line, int $orderIndex): ?string
    {
        $variant = $this->nullIfBlank($line['variant'] ?? null);
        if ($variant === null || empty($menuItem->variants)) {
            return $variant;
        }

        foreach ($menuItem->variants as $knownVariant) {
            if (mb_strtolower($knownVariant) === mb_strtolower($variant)) {
                return $knownVariant;
            }
        }

        throw new RuntimeException(sprintf(
            'Order #%d: "%s" is not a variant of %s (expected one of: %s).',
            $orderIndex + 1,
            $variant,
            $menuItem->name,
            implode(', ', $menuItem->variants),
        ));
    }

    /**
     * A fingerprint of an order's contents, used to skip orders imported before.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $lines
     */
    private function orderSignature(array $attributes, array $lines): string
    {
        return json_encode([
            $this->nullIfBlank($attributes['content'] ?? null),
            (int) ($attributes['participant_count'] ?? 0),
            $this->nullIfBlank($attributes['notes'] ?? null),
            $this->nullIfBlank($attributes['attendee_notes'] ?? null),
            array_values($attributes['attendees'] ?? []),
            $attributes['verdict'] ?? 'pending',
            array_map(fn (array $line): array => [
                (int) $line['menu_item_id'],
                $this->nullIfBlank($line['variant'] ?? null),
                round((float) $line['quantity'], 2),
                $this->nullIfBlank($line['notes'] ?? null),
            ], $lines),
        ]);
    }

    private function nullIfBlank(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
