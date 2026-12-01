<?php

namespace App\Services\Accounting;

use App\Models\Accounting\AccOffice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class AccOfficeService
{
    /**
     * @param  array<int, AccOffice>  $nodes
     * @return array<int, AccOffice>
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
                    $node->children->sortBy('code')->values()->all(),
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
     * @param  array<int, AccOffice>  $roots
     * @return array<int, AccOffice>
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
     * @return array<int, AccOffice>
     */
    public function getFullTreeList(): array
    {
        $all = AccOffice::query()->orderBy('code')->get();
        $childrenMap = $all->groupBy('parent_id');
        $roots = $all->whereNull('parent_id')->values();

        $this->attachChildren($roots->all(), $childrenMap);

        return $this->buildFlatTree($roots->sortBy('code')->values()->all());
    }

    public function getFilteredList(array $filters): LengthAwarePaginator
    {
        $q = trim((string) ($filters['q'] ?? ''));

        $offices = AccOffice::query()
            ->with('parent')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', '%' . $q . '%')
                        ->orWhere('code', 'like', '%' . $q . '%')
                        ->orWhere('country_code', 'like', '%' . $q . '%');
                });
            })
            ->orderBy('code')
            ->paginate(30)
            ->withQueryString();

        foreach ($offices as $office) {
            $office->depth = 0;
            $office->is_root = true;
            $office->has_children = false;
            $office->children_count = 0;
            $office->ancestor_names = [];
            $office->is_last_child = false;
        }

        return $offices;
    }

    /**
     * @return array{total: int, roots: int, system: int, currencies: \Illuminate\Support\Collection}
     */
    public function getStats(): array
    {
        return [
            'total' => AccOffice::query()->count(),
            'roots' => AccOffice::query()->whereNull('parent_id')->count(),
            'system' => AccOffice::query()->whereIn('code', config('accounting.system_office_codes', []))->count(),
            'currencies' => AccOffice::query()
                ->selectRaw('currency, count(*) as count')
                ->groupBy('currency')
                ->pluck('count', 'currency'),
        ];
    }
}