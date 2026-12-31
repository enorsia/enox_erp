<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class AccAccount extends BaseModel
{
    protected $table = 'acc_accounts';

    private static ?array $descendantMap = null;

    protected $fillable = [
        'name',
        'parent_id',
        'level',
        'is_posting',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'level' => 'integer',
            'is_posting' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public static function maxNested(): int
    {
        return max(1, (int) config('accounting.max_nested', 3));
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(AccExpense::class, 'account_id');
    }

    public function hasPostedExpenses(): bool
    {
        return static::query()
            ->whereIn('id', [$this->id, ...$this->descendantIds()])
            ->whereHas('expenses')
            ->exists();
    }

    public static function treeList(?string $search = null): Collection
    {
        $grouped = static::query()->orderBy('id')->get()->groupBy(fn (self $item) => $item->parent_id ?? 0);

        $walk = function (int $parentId, int $depth, array $ancestorIds, array $names) use (&$walk, $grouped): array {
            $rows = [];
            foreach ($grouped->get($parentId, collect()) as $item) {
                $item->depth = $depth;
                $item->ancestor_ids = $ancestorIds;
                $item->path = implode(' -> ', [...$names, $item->name]);
                $item->child_count = $grouped->get($item->id, collect())->count();
                $item->has_children = $item->child_count > 0;
                $rows[] = $item;
                array_push($rows, ...$walk($item->id, $depth + 1, [...$ancestorIds, $item->id], [...$names, $item->name]));
            }

            return $rows;
        };

        $rows = collect($walk(0, 0, [], []));

        if ($search) {
            $needle = mb_strtolower($search);
            $rows = $rows->filter(fn (self $item) => str_contains(mb_strtolower($item->name), $needle))->values();
        }

        return $rows;
    }

    public static function activeBranch(Collection $accounts): Collection
    {
        $active = [];
        foreach ($accounts as $account) {
            $active[(int) $account->id] = (bool) $account->is_active;
        }

        return $accounts->filter(function (self $account) use ($active) {
            if (! ($active[(int) $account->id] ?? false)) {
                return false;
            }
            foreach ($account->ancestor_ids ?? [] as $ancestorId) {
                if (! ($active[(int) $ancestorId] ?? false)) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    public static function parentOptions(?self $exclude = null): Collection
    {
        $max = static::maxNested();
        $blocked = $exclude ? [...$exclude->descendantIds(), $exclude->id] : [];
        $grouped = static::query()->orderBy('id')->get(['id', 'name', 'level', 'parent_id', 'is_posting', 'is_active'])
            ->groupBy(fn (self $item) => $item->parent_id ?? 0);

        $walk = function (int $parentId, array $names) use (&$walk, $grouped, $max, $blocked, $exclude): array {
            $rows = [];
            foreach ($grouped->get($parentId, collect()) as $item) {
                if (! $item->is_active) {
                    if ($exclude && (int) $exclude->parent_id === (int) $item->id) {
                        $item->path = implode(' › ', [...$names, $item->name]);
                        $rows[] = $item;
                    }
                    continue;
                }
                $item->path = implode(' › ', [...$names, $item->name]);
                $allowed = ! $item->is_posting && $item->level < $max && ! in_array($item->id, $blocked, true);
                if ($allowed || ($exclude && (int) $exclude->parent_id === (int) $item->id)) {
                    $rows[] = $item;
                }
                array_push($rows, ...$walk($item->id, [...$names, $item->name]));
            }

            return $rows;
        };

        return collect($walk(0, []));
    }

    public function descendantIds(): array
    {
        static::$descendantMap ??= static::buildDescendantMap(static::query()->get(['id', 'parent_id']));

        return static::$descendantMap[$this->id] ?? [];
    }

    public static function descendantIdsFrom(Collection $accounts, int $id): array
    {
        return static::buildDescendantMap($accounts)[$id] ?? [];
    }

    private static function buildDescendantMap(Collection $accounts): array
    {
        $children = [];
        foreach ($accounts as $account) {
            $children[(int) ($account->parent_id ?? 0)][] = (int) $account->id;
        }

        $map = [];
        $walk = function (int $id) use (&$walk, &$map, $children): array {
            if (isset($map[$id])) {
                return $map[$id];
            }

            $ids = [];
            foreach ($children[$id] ?? [] as $childId) {
                $ids[] = $childId;
                array_push($ids, ...$walk($childId));
            }

            return $map[$id] = $ids;
        };

        foreach ($children as $childIds) {
            foreach ($childIds as $id) {
                $walk($id);
            }
        }

        return $map;
    }
}
