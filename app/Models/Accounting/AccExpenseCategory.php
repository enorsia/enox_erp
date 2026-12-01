<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccExpenseCategory extends Model
{
    protected $table = 'acc_expense_categories';

    protected $fillable = [
        'parent_id',
        'acc_office_id',
        'name',
        'code',
        'sort',
        'type',
        'default_settlement',
        'is_recurring',
        'recurring_amount',
        'recurring_currency',
        'is_system_fed',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort' => 'integer',
            'is_recurring' => 'boolean',
            'is_system_fed' => 'boolean',
            'is_active' => 'boolean',
            'recurring_amount' => 'decimal:2',
        ];
    }

    /**
     * Next code for an office: 20001+ for BD (20000), 30001+ for UK (30000).
     *
     * @throws \InvalidArgumentException|\RuntimeException
     */
    public static function generateNextCode(int $accOfficeId): string
    {
        $office = AccOffice::query()->findOrFail($accOfficeId);

        if (! $office->acceptsExpenseCategories()) {
            throw new \InvalidArgumentException('Expense categories cannot be assigned to the parent company office.');
        }

        $base = (int) $office->code;
        $min = $base + 1;
        $max = $base + 9999;

        $maxUsed = static::query()
            ->where('acc_office_id', $accOfficeId)
            ->pluck('code')
            ->map(fn (string $code) => (int) $code)
            ->filter(fn (int $value) => $value >= $min && $value <= $max)
            ->max();

        $next = $maxUsed ? $maxUsed + 1 : $min;

        if ($next > $max) {
            throw new \RuntimeException('No category codes remaining for this office.');
        }

        return (string) $next;
    }

    public static function types(): array
    {
        return array_keys(config('accounting.expense_types', []));
    }

    public static function settlements(): array
    {
        return array_keys(config('accounting.expense_settlements', []));
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(AccOffice::class, 'acc_office_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function hasChildren(): bool
    {
        return $this->children()->exists();
    }

    /**
     * Flat category tree for filters (all active nodes, depth-first, breadcrumb labels).
     *
     * @return list<array{id: int, label: string, acc_office_id: int}>
     */
    public static function treeFilterOptions(?int $officeId = null): array
    {
        $officeQuery = AccOffice::query()
            ->whereIn('code', config('accounting.expense_category_office_codes', []))
            ->orderBy('code');

        if ($officeId !== null) {
            $officeQuery->whereKey($officeId);
        }

        $options = [];
        foreach ($officeQuery->get() as $office) {
            $all = static::query()
                ->where('acc_office_id', $office->id)
                ->where('is_active', true)
                ->orderBy('sort')
                ->orderBy('name')
                ->get();

            $byParent = $all->groupBy(fn (self $row) => $row->parent_id ?? 'root');

            $walk = function ($parentKey, array $ancestors) use (&$walk, $byParent, &$options, $office, $officeId): void {
                foreach ($byParent->get($parentKey, collect()) as $category) {
                    $parts = array_merge($ancestors, [$category->name]);
                    $path = implode(' › ', $parts);
                    $label = $officeId === null
                        ? $office->name.' — '.$path
                        : $path;

                    $options[] = [
                        'id' => $category->id,
                        'acc_office_id' => $category->acc_office_id,
                        'label' => $label,
                    ];

                    $walk($category->id, $parts);
                }
            };

            $walk('root', []);
        }

        return $options;
    }

    /**
     * @return array<int, list<array{id: int, label: string, acc_office_id: int}>>
     */
    public static function treeFilterOptionsByOffice(): array
    {
        $map = [];
        foreach (
            AccOffice::query()
                ->whereIn('code', config('accounting.expense_category_office_codes', []))
                ->orderBy('code')
                ->get() as $office
        ) {
            $map[$office->id] = self::treeFilterOptions($office->id);
        }

        return $map;
    }

    /**
     * Category IDs to match on the expenses list (leaf = self; group = descendant leaves).
     *
     * @return list<int>|null null when the category is missing or inactive
     */
    public static function expenseFilterCategoryIds(int $categoryId): ?array
    {
        $category = static::query()->find($categoryId);
        if ($category === null || ! $category->is_active) {
            return null;
        }

        $all = static::query()
            ->where('acc_office_id', $category->acc_office_id)
            ->get();

        $byParent = $all->groupBy('parent_id');
        $hasChildren = $byParent->get($categoryId, collect())->isNotEmpty();

        if (! $hasChildren) {
            return [$categoryId];
        }

        $descendantIds = self::descendantIds($categoryId, $all);

        $leafIds = $all
            ->whereIn('id', $descendantIds)
            ->filter(fn (self $c) => $byParent->get($c->id, collect())->isEmpty())
            ->pluck('id')
            ->values()
            ->all();

        return $leafIds !== [] ? $leafIds : null;
    }

    /**
     * @return list<array{id: int, label: string, default_settlement: string, acc_office_id: int, type: string}>
     */
    public static function leafSelectOptions(?int $officeId = null): array
    {
        $query = static::query()
            ->whereDoesntHave('children')
            ->where('is_active', true)
            ->where('is_system_fed', false)
            ->orderBy('acc_office_id')
            ->orderBy('name');

        if ($officeId !== null) {
            $query->where('acc_office_id', $officeId);
        }

        $leaves = $query->with('office')->get();
        $byId = static::query()->get()->keyBy('id');

        return $leaves->map(function (self $leaf) use ($byId): array {
            $parts = [];
            $current = $leaf;
            while ($current) {
                array_unshift($parts, $current->name);
                $current = $current->parent_id ? $byId->get($current->parent_id) : null;
            }

            return [
                'id' => $leaf->id,
                'acc_office_id' => $leaf->acc_office_id,
                'label' => $leaf->office->name.' — '.implode(' › ', $parts),
                'default_settlement' => $leaf->default_settlement,
                'type' => $leaf->type,
            ];
        })->values()->all();
    }

    public function isSystemFed(): bool
    {
        return (bool) $this->is_system_fed;
    }

    public static function parentWouldCreateCycle(?int $categoryId, ?int $parentId): bool
    {
        if ($parentId === null) {
            return false;
        }

        if ($categoryId !== null && $parentId === $categoryId) {
            return true;
        }

        $visited = [];
        $current = $parentId;

        while ($current !== null) {
            if ($categoryId !== null && $current === $categoryId) {
                return true;
            }

            if (isset($visited[$current])) {
                return true;
            }

            $visited[$current] = true;
            $current = self::query()->whereKey($current)->value('parent_id');
        }

        return false;
    }

    /**
     * @return list<array{id: int, label: string, acc_office_id: int}>
     */
    public static function parentSelectOptions(int $accOfficeId, ?int $excludeId = null): array
    {
        $all = self::query()
            ->where('acc_office_id', $accOfficeId)
            ->orderBy('sort')
            ->orderBy('name')
            ->get();

        $excludeIds = $excludeId ? self::descendantIds($excludeId, $all) : [];
        if ($excludeId) {
            $excludeIds[] = $excludeId;
        }

        $byParent = $all->groupBy(fn (self $row) => $row->parent_id ?? 'root');
        $options = [];

        $walk = function ($parentKey, int $depth) use (&$walk, $byParent, &$options, $excludeIds, $accOfficeId): void {
            foreach ($byParent->get($parentKey, collect()) as $category) {
                if (in_array($category->id, $excludeIds, true)) {
                    continue;
                }

                $options[] = [
                    'id' => $category->id,
                    'acc_office_id' => $accOfficeId,
                    'label' => str_repeat('— ', $depth) . $category->name . ' (' . $category->code . ')',
                ];

                $walk($category->id, $depth + 1);
            }
        };

        $walk('root', 0);

        return $options;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, self>  $all
     * @return list<int>
     */
    private static function descendantIds(int $rootId, $all): array
    {
        $byParent = $all->groupBy('parent_id');
        $ids = [];

        $walk = function (int $parentId) use (&$walk, $byParent, &$ids): void {
            foreach ($byParent->get($parentId, collect()) as $child) {
                $ids[] = $child->id;
                $walk($child->id);
            }
        };

        $walk($rootId);

        return $ids;
    }

    /**
     * @return array<string, mixed>
     */
    public function inheritableAttributes(): array
    {
        return $this->only([
            'type',
            'default_settlement',
            'is_recurring',
            'recurring_amount',
            'recurring_currency',
            'is_system_fed',
            'is_active',
        ]);
    }
}