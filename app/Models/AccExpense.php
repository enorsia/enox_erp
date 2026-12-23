<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class AccExpense extends BaseModel
{
    protected $table = 'acc_expenses';

    protected $fillable = [
        'account_id',
        'expense_date',
        'amount',
        'note',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'account_id' => 'integer',
            'expense_date' => 'date',
            'amount' => 'decimal:2',
            'is_published' => 'boolean',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(AccAccount::class, 'account_id');
    }

    public static function filtered(array $filters, Collection $accounts): Builder
    {
        $search = trim((string) ($filters['q'] ?? ''));
        $accountId = (int) ($filters['account_id'] ?? 0) ?: null;
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $published = in_array((string) ($filters['published'] ?? ''), ['0', '1'], true) ? (string) $filters['published'] : '';
        $accountIds = [];

        if ($accountId) {
            $account = $accounts->firstWhere('id', $accountId);
            $accountIds = $account
                ? [$account->id, ...AccAccount::descendantIdsFrom($accounts, (int) $account->id)]
                : [$accountId];
        }

        return self::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('note', 'like', '%' . $search . '%')
                        ->orWhereHas('account', fn ($account) => $account->where('name', 'like', '%' . $search . '%'));
                });
            })
            ->when($accountIds !== [], fn ($query) => $query->whereIn('account_id', $accountIds))
            ->when($dateFrom, fn ($query) => $query->where('expense_date', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->where('expense_date', '<=', $dateTo))
            ->when($published !== '', fn ($query) => $query->where('is_published', $published === '1'))
            ->orderByDesc('expense_date')
            ->orderByDesc('id');
    }

    public static function summaryRows(array $filters, Collection $accounts): Collection
    {
        $filters['published'] = '1';
        $search = trim((string) ($filters['q'] ?? ''));
        $filters['q'] = '';

        $query = self::filtered($filters, $accounts);

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $ids = [];
            foreach ($accounts as $account) {
                if (! str_contains(mb_strtolower($account->name), $needle)) {
                    continue;
                }
                $ids[] = (int) $account->id;
                foreach (AccAccount::descendantIdsFrom($accounts, (int) $account->id) as $descendantId) {
                    $ids[] = (int) $descendantId;
                }
            }
            $ids = array_values(array_unique($ids));
            $query->whereIn('account_id', $ids !== [] ? $ids : [0]);
        }

        return $query
            ->reorder()
            ->toBase()
            ->select('account_id')
            ->selectRaw("DATE_FORMAT(expense_date, '%Y-%m') as month_key")
            ->selectRaw('SUM(amount) as total')
            ->groupBy('account_id')
            ->groupByRaw("DATE_FORMAT(expense_date, '%Y-%m')")
            ->get();
    }
}
