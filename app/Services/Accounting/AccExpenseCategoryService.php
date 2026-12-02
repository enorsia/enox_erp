<?php

namespace App\Services\Accounting;

use App\Models\Accounting\AccExpenseCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class AccExpenseCategoryService
{
    /**
     * @param  array<int, AccExpenseCategory>  $nodes
     * @return array<int, AccExpenseCategory>
     */
    public function buildFlatTree(array $nodes, int $depth = 0, array $ancestorNames = []): array
    {
        $result = [];

        foreach ($nodes as $node) {
            $node->depth = $depth;
            $node->is_root = $depth === 0;
            $node->has_children = $node->children->isNotEmpty();
            $node->children_count = $node->children->count();
            $node->ancestor_names = $ancestorNames;
            $node->is_last_child = false;

            $result[] = $node;

            if ($node->has_children) {
                $childAncestors = array_merge($ancestorNames, [$node->name]);
                $childNodes = $this->buildFlatTree(
                    $node->children->sortBy(fn ($c) => sprintf('%05d-%s', $c->sort, $c->name))->values()->all(),
                    $depth + 1,
                    $childAncestors
                );
                array_push($result, ...$childNodes);
            }
        }

        $byParent = [];
        foreach ($result as $item) {
            $byParent[$item->parent_id ?? 'root'][] = $item;
        }
        foreach ($byParent as $siblings) {
            if ($siblings !== []) {
                $siblings[array_key_last($siblings)]->is_last_child = true;
            }
        }

        return $result;
    }

    /**
     * @param  array<int, AccExpenseCategory>  $roots
     * @return array<int, AccExpenseCategory>
     */
    public function attachChildren(array $roots, Collection $childrenMap): array
    {
        foreach ($roots as $node) {
            $children = $childrenMap->get($node->id) ?? collect();
            $node->setRelation('children', $children);

            if ($children->isNotEmpty()) {
                $this->attachChildren($children->all(), $childrenMap);
            }
        }

        return $roots;
    }

    /**
     * @return array<int, AccExpenseCategory>
     */
    public function getFullTreeList(?int $accOfficeId = null): array
    {
        $query = AccExpenseCategory::query()
            ->with('office')
            ->orderBy('sort')
            ->orderBy('name');

        if ($accOfficeId) {
            $query->where('acc_office_id', $accOfficeId);
        }

        $all = $query->get();
        $childrenMap = $all->groupBy('parent_id');
        $roots = $all->whereNull('parent_id')->sortBy(fn ($c) => sprintf('%05d-%s', $c->sort, $c->name))->values();

        $this->attachChildren($roots->all(), $childrenMap);

        return $this->buildFlatTree($roots->all());
    }

    public function getFilteredList(array $filters): LengthAwarePaginator
    {
        $q = trim((string) ($filters['q'] ?? ''));
        $officeId = $filters['acc_office_id'] ?? null;
        $isActive = $filters['is_active'] ?? null;
        $type = trim((string) ($filters['type'] ?? ''));
        $allowedTypes = array_keys(config('accounting.expense_types', []));
        $settlement = trim((string) ($filters['settlement'] ?? ''));
        $allowedSettlements = array_keys(config('accounting.expense_settlements', []));

        $categories = AccExpenseCategory::query()
            ->with(['office', 'parent'])
            ->when($officeId !== null && $officeId !== '', fn ($query) => $query->where('acc_office_id', $officeId))
            ->when($isActive !== null && $isActive !== '', fn ($query) => $query->where('is_active', (bool) $isActive))
            ->when($type !== '' && in_array($type, $allowedTypes, true), fn ($query) => $query->where('type', $type))
            ->when($settlement !== '' && in_array($settlement, $allowedSettlements, true), fn ($query) => $query->where('default_settlement', $settlement))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', '%' . $q . '%')
                        ->orWhere('code', 'like', '%' . $q . '%');
                });
            })
            ->orderBy('sort')
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        foreach ($categories as $category) {
            $category->depth = 0;
            $category->is_root = true;
            $category->has_children = false;
            $category->children_count = 0;
            $category->ancestor_names = [];
            $category->is_last_child = false;
        }

        return $categories;
    }

    /**
     * Keep nodes matching the type plus ancestors needed for tree context.
     *
     * @param  array<int, AccExpenseCategory>  $flatList
     * @return array<int, AccExpenseCategory>
     */
    public function filterFlatTreeByType(array $flatList, string $type): array
    {
        if ($flatList === []) {
            return [];
        }

        $byId = collect($flatList)->keyBy('id');
        $keepIds = [];

        foreach ($flatList as $node) {
            if ($node->type !== $type) {
                continue;
            }

            $current = $node;
            while ($current) {
                $keepIds[$current->id] = true;
                $current = $current->parent_id ? $byId->get($current->parent_id) : null;
            }
        }

        return array_values(array_filter($flatList, fn (AccExpenseCategory $node) => isset($keepIds[$node->id])));
    }

    /**
     * Keep nodes matching default settlement plus ancestors for tree context.
     *
     * @param  array<int, AccExpenseCategory>  $flatList
     * @return array<int, AccExpenseCategory>
     */
    public function filterFlatTreeBySettlement(array $flatList, string $settlement): array
    {
        if ($flatList === []) {
            return [];
        }

        $byId = collect($flatList)->keyBy('id');
        $keepIds = [];

        foreach ($flatList as $node) {
            if ($node->default_settlement !== $settlement) {
                continue;
            }

            $current = $node;
            while ($current) {
                $keepIds[$current->id] = true;
                $current = $current->parent_id ? $byId->get($current->parent_id) : null;
            }
        }

        return array_values(array_filter($flatList, fn (AccExpenseCategory $node) => isset($keepIds[$node->id])));
    }

    /**
     * @return array{total: int, active: int, inactive: int, types: \Illuminate\Support\Collection}
     */
    public function getStats(?int $accOfficeId = null): array
    {
        $base = AccExpenseCategory::query();
        if ($accOfficeId) {
            $base->where('acc_office_id', $accOfficeId);
        }

        return [
            'total' => (clone $base)->count(),
            'active' => (clone $base)->where('is_active', true)->count(),
            'inactive' => (clone $base)->where('is_active', false)->count(),
            'types' => (clone $base)
                ->selectRaw('type, count(*) as count')
                ->groupBy('type')
                ->pluck('count', 'type'),
        ];
    }
}