<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class ChartAccount extends BaseModel
{
    protected $fillable = [
        'name',
        'parent_id',
        'level',
        'is_posting',
    ];

    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'level' => 'integer',
            'is_posting' => 'boolean',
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

    public function hasChildren(): bool
    {
        return $this->children()->exists();
    }

    public function isFixed(): bool
    {
        return $this->parent_id === null;
    }

    public static function treeList(?string $search = null): Collection
    {
        $all = static::query()->orderBy('id')->get();
        $grouped = $all->groupBy(fn (self $item) => $item->parent_id ?? 0);

        $walk = function (int $parentId, int $depth, array $ancestorIds) use (&$walk, $grouped): array {
            $rows = [];
            foreach ($grouped->get($parentId, collect()) as $item) {
                $item->depth = $depth;
                $item->ancestor_ids = $ancestorIds;
                $item->child_count = $grouped->get($item->id, collect())->count();
                $item->has_children = $item->child_count > 0;
                $rows[] = $item;
                $rows = array_merge($rows, $walk($item->id, $depth + 1, [...$ancestorIds, $item->id]));
            }

            return $rows;
        };

        $rows = collect($walk(0, 0, []));

        if ($search !== null && $search !== '') {
            $needle = mb_strtolower($search);
            $rows = $rows->filter(fn (self $item) => str_contains(mb_strtolower($item->name), $needle))->values();
        }

        return $rows;
    }

    public static function parentOptions(?self $exclude = null): Collection
    {
        $max = static::maxNested();
        $all = static::query()->orderBy('id')->get(['id', 'name', 'level', 'parent_id', 'is_posting']);
        $grouped = $all->groupBy(fn (self $item) => $item->parent_id ?? 0);
        $blocked = [];

        if ($exclude) {
            $blocked = $exclude->descendantIds();
            $blocked[] = $exclude->id;
        }

        $walk = function (int $parentId, array $path) use (&$walk, $grouped, $max, $blocked, $exclude): array {
            $rows = [];
            foreach ($grouped->get($parentId, collect()) as $item) {
                $nextPath = [...$path, $item->name];
                $item->path = implode(' › ', $nextPath);
                $allowed = ! $item->is_posting
                    && $item->level < $max
                    && ! in_array($item->id, $blocked, true);
                $isCurrentParent = $exclude && (int) $exclude->parent_id === (int) $item->id;

                if ($allowed || $isCurrentParent) {
                    $rows[] = $item;
                }

                $rows = array_merge($rows, $walk($item->id, $nextPath));
            }

            return $rows;
        };

        return collect($walk(0, []));
    }

    public function descendantIds(): array
    {
        $ids = [];
        $queue = [$this->id];

        while ($queue) {
            $children = static::query()->whereIn('parent_id', $queue)->pluck('id')->all();
            $ids = array_merge($ids, $children);
            $queue = $children;
        }

        return $ids;
    }

    public function subtreeHeight(): int
    {
        $max = $this->level;
        $queue = [$this->id];

        while ($queue) {
            $children = static::query()->whereIn('parent_id', $queue)->get(['id', 'level']);
            $queue = [];
            foreach ($children as $child) {
                $max = max($max, (int) $child->level);
                $queue[] = $child->id;
            }
        }

        return $max - $this->level;
    }

    public function refreshDescendantLevels(): void
    {
        foreach ($this->children as $child) {
            $child->update(['level' => $this->level + 1]);
            $child->refreshDescendantLevels();
        }
    }
}
