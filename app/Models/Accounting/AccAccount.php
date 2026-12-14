<?php

namespace App\Models\Accounting;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccAccount extends BaseModel
{
    protected $table = 'acc_accounts';

    protected $fillable = [
        'account_code',
        'account_name',
        'parent_id',
        'account_type',
        'normal_balance',
        'level',
        'is_group',
        'cash_bank_type',
        'office_id',
        'is_active',
        'description',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'level' => 'integer',
            'is_group' => 'boolean',
            'office_id' => 'integer',
            'is_active' => 'boolean',
            'is_system' => 'boolean',
        ];
    }

    public const CODE_SEGMENT_COUNT = 4;

    public const TYPES = [
        'asset' => 'Asset',
        'liability' => 'Liability',
        'equity' => 'Equity',
        'income' => 'Income',
        'expense' => 'Expense'
    ];

    public static function getTypeRootCodes(): array
    {
        return array_combine(
            array_keys(self::TYPES),
            [
                '100-000-000-000',
                '200-000-000-000',
                '300-000-000-000',
                '400-000-000-000',
                '500-000-000-000',
            ]
        );
    }

    public static function parentAccounts(?self $exclude = null): Collection
    {
        $parents = static::query()
            ->where('is_group', true)
            ->when($exclude, fn (Builder $q) => $q->where('id', '!=', $exclude->id))
            ->orderBy('account_code')
            ->get(['id', 'account_code', 'account_name', 'account_type', 'level', 'parent_id']);

        return $parents;
    }

    public static function treeBuilder(Collection $accounts, bool $includeAccountCode = true): Collection
    {
        if ($accounts->isEmpty()) {
            return $accounts;
        }
        $byId = [];

        $missingParentIds = $accounts->pluck('parent_id')->filter()->unique()->values();

        while ($missingParentIds->isNotEmpty()) {
            $rows = static::query()
                ->whereIn('id', $missingParentIds)
                ->get(['id', 'account_name', 'parent_id']);

            if ($rows->isEmpty()) {
                break;
            }

            foreach ($rows as $row) {
                $byId[$row->id] = $row;
            }

            $missingParentIds = $rows->pluck('parent_id')->filter()
                ->unique()
                ->reject(fn ($id) => isset($byId[$id]))
                ->values();
        }

        foreach ($accounts as $account) {
            $breadCoumb = static::treePathForAccount($account, $byId);
            if($includeAccountCode) $breadCoumb = $account->account_code . ' - ' . $breadCoumb;
            $account->setAttribute('tree_path', $breadCoumb);
        }

        return $accounts;
    }

    public static function treePathForAccount(self $account, array $ancestorsById = []): string
    {
        $segments = [$account->account_name];
        $parentId = $account->parent_id;

        while ($parentId) {
            $parent = $ancestorsById[$parentId] ?? static::query()
                ->whereKey($parentId)
                ->first(['id', 'account_name', 'parent_id']);

            if (! $parent) {
                break;
            }

            $ancestorsById[$parent->id] = $parent;
            array_unshift($segments, $parent->account_name);
            $parentId = $parent->parent_id;
        }

        return implode(' > ', $segments);
    }

    // CODE ORGANIZATION;



    // fixing



    public const TYPE_ROOT_CODES = [
        'asset' => '100-000-000-000',
        'liability' => '200-000-000-000',
        'equity' => '300-000-000-000',
        'income' => '400-000-000-000',
        'expense' => '500-000-000-000',
    ]; /// used





    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(AccOffice::class, 'office_id');
    }

    public static function defaultNormalBalance(string $accountType): string
    {
        return in_array($accountType, ['liability', 'equity', 'income'], true) ? 'credit' : 'debit';
    }

    public function voucherLines()
    {
        return $this->hasMany(AccVoucherLine::class, 'account_id');
    }

    public function journalLines()
    {
        return $this->hasMany(AccJournalLine::class, 'account_id');
    }

    public function hasPostedLines(): bool
    {
        if (! Schema::hasTable('acc_journal_lines')) {
            return false;
        }

        return DB::table('acc_journal_lines')->where('account_id', $this->id)->exists();
    }

    public function hasChildren(): bool
    {
        return $this->children()->exists();
    }

    /**
     * @return array{search: string, account_type: mixed, is_group: mixed, is_active: mixed, office_id: mixed}
     */
    public static function filtersFromRequest(Request $request): array
    {
        return [
            'search' => $request->string('search')->trim()->toString(),
            'account_type' => $request->input('account_type'),
            'is_group' => $request->input('is_group'),
            'is_active' => $request->input('is_active'),
            'office_id' => $request->input('office_id'),
        ];
    }

    /**
     * @param  array{search?: string, account_type?: mixed, is_group?: mixed, is_active?: mixed, office_id?: mixed}  $filters
     */
    public static function hasListFilters(array $filters): bool
    {
        return ($filters['search'] ?? '') !== ''
            || filled($filters['account_type'] ?? null)
            || filled($filters['is_group'] ?? null)
            || filled($filters['is_active'] ?? null)
            || filled($filters['office_id'] ?? null);
    }

    /**
     * @param  array{search?: string, account_type?: mixed, is_group?: mixed, is_active?: mixed, office_id?: mixed}  $filters
     */
    public static function applyListFilters(Builder $query, array $filters): Builder
    {
        $search = (string) ($filters['search'] ?? '');

        return $query
            ->when($search !== '', function (Builder $inner) use ($search) {
                $inner->where(function (Builder $searchQuery) use ($search) {
                    $searchQuery->where('account_code', 'like', "%{$search}%")
                        ->orWhere('account_name', 'like', "%{$search}%");
                });
            })
            ->when(filled($filters['account_type'] ?? null), fn (Builder $q) => $q->where('account_type', $filters['account_type']))
            ->when(filled($filters['is_group'] ?? null), fn (Builder $q) => $q->where('is_group', (bool) (int) $filters['is_group']))
            ->when(filled($filters['is_active'] ?? null), fn (Builder $q) => $q->where('is_active', (bool) (int) $filters['is_active']))
            ->when(filled($filters['office_id'] ?? null), function (Builder $q) use ($filters) {
                $officeId = (int) $filters['office_id'];
                if ($officeId === 0) {
                    $q->whereNull('office_id');
                } else {
                    $q->where(function (Builder $officeQuery) use ($officeId) {
                        $officeQuery->whereNull('office_id')
                            ->orWhere('office_id', $officeId);
                    });
                }
            });
    }

    /**
     * Filtered accounts with breadcrumb path (e.g. Assets > Liquid Assets > Bank), paginated.
     *
     * @param  array{search?: string, account_type?: mixed, is_group?: mixed, is_active?: mixed, office_id?: mixed}  $filters
     */
    public static function getAccountTree(array $filters, int $perPage = 30): LengthAwarePaginator
    {
        $paginator = static::applyListFilters(static::query(), $filters)
            ->with(['parent:id,account_code,account_name', 'office:id,code,name'])
            ->orderBy('account_code')
            ->paginate($perPage)
            ->withQueryString();

        static::attachTreePaths($paginator->getCollection());

        return $paginator;
    }

    /**
     * @param  Collection<int, self>  $accounts
     * @return Collection<int, self>
     */
    public static function attachTreePaths(Collection $accounts): Collection
    {
        if ($accounts->isEmpty()) {
            return $accounts;
        }

        /** @var array<int, self> $byId */
        $byId = [];

        $missingParentIds = $accounts->pluck('parent_id')->filter()->unique()->values();

        while ($missingParentIds->isNotEmpty()) {
            $rows = static::query()
                ->whereIn('id', $missingParentIds)
                ->get(['id', 'account_name', 'parent_id']);

            if ($rows->isEmpty()) {
                break;
            }

            foreach ($rows as $row) {
                $byId[$row->id] = $row;
            }

            $missingParentIds = $rows->pluck('parent_id')->filter()
                ->unique()
                ->reject(fn ($id) => isset($byId[$id]))
                ->values();
        }

        foreach ($accounts as $account) {
            $account->setAttribute('tree_path', static::treePathForAccount($account, $byId));
        }

        return $accounts;
    }

    /**
     * @param  array<int, self>  $ancestorsById
     */


    /**
     * Parent dropdown label: account code plus ancestor names (e.g. 100-010-000-000 - Assets>Liquid>Bank).
     */
    public function parentOptionLabel(): string
    {
        $path = $this->getAttribute('tree_path');
        if ($path === null) {
            $path = static::treePathForAccount($this);
        }
        $breadcrumb = str_replace(' > ', '>', $path);

        return $this->account_code.' - '.$breadcrumb;
    }

    /**
     * Group accounts that can be parents, with {@see attachTreePaths()} applied.
     *
     * @return Collection<int, self>
     */
    public static function groupParentsForSelect(?self $exclude = null): Collection
    {
        $parents = static::query()
            ->where('is_group', true)
            ->when($exclude, fn (Builder $q) => $q->where('id', '!=', $exclude->id))
            ->orderBy('account_code')
            ->get(['id', 'account_code', 'account_name', 'account_type', 'level', 'parent_id']);

            dd($parents->toArray());

        return static::attachTreePaths($parents);
    }

    public static function typeLabelFor(string $accountType): string
    {
        return match ($accountType) {
            'asset' => 'Asset',
            'liability' => 'Liability',
            'equity' => 'Equity',
            'income' => 'Income',
            'expense' => 'Expense',
            default => ucfirst($accountType),
        };
    }

    /**
     * @return array<string, string> value => label for selects
     */
    public static function typeOptions(): array
    {
        $options = [];
        foreach (self::TYPES as $type) {
            $options[$type] = self::typeLabelFor($type);
        }

        return $options;
    }

    public function typeLabel(): string
    {
        return static::typeLabelFor((string) $this->account_type);
    }

    public static function typeRootCode(string $accountType): string
    {
        if (! isset(self::TYPE_ROOT_CODES[$accountType])) {
            throw new InvalidArgumentException('Invalid account type for root code.');
        }

        return self::TYPE_ROOT_CODES[$accountType];
    }

    /**
     * Generate the next account code under a parent, or the type root when parent is null.
     *
     * @throws InvalidArgumentException
     */
    public static function generateAccountCode(?int $parentId, string $accountType): string
    {
        if (! array_key_exists($accountType, self::TYPES)) {
            throw new InvalidArgumentException('Invalid account type.');
        }

        if ($parentId === null) {
            $code = self::typeRootCode($accountType);
            if (static::query()->where('account_code', $code)->exists()) {
                throw new InvalidArgumentException('The type root account already exists. Choose a parent group.');
            }

            return $code;
        }

        /** @var self|null $parent */
        $parent = static::query()->find($parentId);
        if (! $parent) {
            throw new InvalidArgumentException('Parent account not found.');
        }

        if ($parent->account_type !== $accountType) {
            throw new InvalidArgumentException('Account type must match the parent account type.');
        }

        if (! $parent->is_group) {
            throw new InvalidArgumentException('Parent must be a group account.');
        }

        $newLevel = (int) $parent->level + 1;
        if ($newLevel > self::CODE_SEGMENT_COUNT) {
            throw new InvalidArgumentException('Maximum chart depth reached for this branch.');
        }

        $segments = self::parseAccountCode($parent->account_code);
        $nextValue = self::nextSegmentValueForParent($parentId, $newLevel);

        if ($nextValue > 999) {
            throw new InvalidArgumentException('No account codes left at this level.');
        }

        $segments[$newLevel - 1] = sprintf('%03d', $nextValue);

        for ($index = $newLevel; $index < self::CODE_SEGMENT_COUNT; $index++) {
            $segments[$index] = '000';
        }

        return self::formatAccountCode($segments);
    }

    /**
     * @return list<string>
     */
    public static function parseAccountCode(string $accountCode): array
    {
        $parts = explode('-', $accountCode);

        if (count($parts) !== self::CODE_SEGMENT_COUNT) {
            throw new InvalidArgumentException('Account code must have four segments.');
        }

        $segments = [];

        foreach ($parts as $part) {
            if (! preg_match('/^\d{3}$/', $part)) {
                throw new InvalidArgumentException('Each account code segment must be three digits.');
            }
            $segments[] = $part;
        }

        return $segments;
    }

    /**
     * @param  list<string>  $segments
     */
    public static function formatAccountCode(array $segments): string
    {
        if (count($segments) !== self::CODE_SEGMENT_COUNT) {
            throw new InvalidArgumentException('Account code requires four segments.');
        }

        return implode('-', $segments);
    }

    private static function nextSegmentValueForParent(int $parentId, int $level): int
    {
        $max = 0;

        static::query()
            ->where('parent_id', $parentId)
            ->pluck('account_code')
            ->each(function (string $code) use ($level, &$max) {
                $segments = self::parseAccountCode($code);
                $max = max($max, (int) $segments[$level - 1]);
            });

        return $max + 1;
    }
}
