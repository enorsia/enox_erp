<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccOffice extends Model
{
    protected $table = 'acc_offices';

    protected $fillable = [
        'name',
        'code',
        'currency',
        'country_code',
        'parent_id',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function isSystem(): bool
    {
        return in_array($this->code, config('accounting.system_office_codes', []), true);
    }

    public function acceptsExpenseCategories(): bool
    {
        return in_array($this->code, config('accounting.expense_category_office_codes', []), true);
    }

    public static function forExpenseCategories(): Builder
    {
        return static::query()
            ->whereIn('code', config('accounting.expense_category_office_codes', []))
            ->orderBy('code');
    }

    public function hasChildren(): bool
    {
        return $this->children()->exists();
    }

    /**
     * Returns true when assigning $parentId under $officeId would create a cycle.
     */
    public static function parentWouldCreateCycle(?int $officeId, ?int $parentId): bool
    {
        if ($parentId === null) {
            return false;
        }

        if ($officeId !== null && $parentId === $officeId) {
            return true;
        }

        $visited = [];
        $current = $parentId;

        while ($current !== null) {
            if ($officeId !== null && $current === $officeId) {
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
     * Flat list of offices for parent select (excludes $excludeId and its descendants).
     *
     * @return list<array{id: int, label: string}>
     */
    public static function parentSelectOptions(?int $excludeId = null): array
    {
        $all = self::query()->orderBy('code')->get();
        $excludeIds = $excludeId ? self::descendantIds($excludeId, $all) : [];

        if ($excludeId) {
            $excludeIds[] = $excludeId;
        }

        $byParent = $all->groupBy(fn (self $row) => $row->parent_id ?? 'root');
        $options = [];

        $walk = function ($parentKey, int $depth) use (&$walk, $byParent, &$options, $excludeIds): void {
            foreach ($byParent->get($parentKey, collect()) as $office) {
                if (in_array($office->id, $excludeIds, true)) {
                    continue;
                }

                $options[] = [
                    'id' => $office->id,
                    'label' => str_repeat('— ', $depth) . $office->name . ' (' . $office->code . ')',
                ];

                $walk($office->id, $depth + 1);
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
}