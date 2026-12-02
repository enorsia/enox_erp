<?php

namespace App\Models\Accounting;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccExpense extends Model
{
    use SoftDeletes;

    protected $table = 'acc_expenses';

    protected $fillable = [
        'category_id',
        'expense_date',
        'period_month',
        'original_amount',
        'currency',
        'fx_rate',
        'amount_gbp',
        'amount_bdt',
        'settlement',
        'payment_method',
        'reference',
        'tax_period',
        'po_number',
        'asset_reference',
        'counterparty',
        'transfer_from_office_id',
        'transfer_to_office_id',
        'related_expense_id',
        'payout_channel',
        'payout_period',
        'payout_reference',
        'notes',
        'source',
        'source_ref',
        'is_capitalized',
        'acc_asset_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'period_month' => 'date',
            'tax_period' => 'date',
            'payout_period' => 'date',
            'original_amount' => 'decimal:2',
            'fx_rate' => 'decimal:6',
            'amount_gbp' => 'decimal:4',
            'amount_bdt' => 'decimal:4',
            'is_capitalized' => 'boolean',
        ];
    }

    /**
     * Operating P&L: manual opex plus system depreciation; excludes capitalized capex
     * and non-operating types (capex, deposit, advance, tax, transfer).
     */
    public function scopeOperatingPnl($query)
    {
        return $query
            ->where('is_capitalized', false)
            ->where(function ($q): void {
                $q->where('source', 'system')
                    ->orWhereHas('category', fn ($c) => $c->where('type', 'opex'));
            });
    }

    public static function settlements(): array
    {
        return array_keys(config('accounting.expense_settlements', []));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(AccExpenseCategory::class, 'category_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(AccExpenseAttachment::class, 'acc_expense_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function transferFromOffice(): BelongsTo
    {
        return $this->belongsTo(AccOffice::class, 'transfer_from_office_id');
    }

    public function transferToOffice(): BelongsTo
    {
        return $this->belongsTo(AccOffice::class, 'transfer_to_office_id');
    }

    public function relatedExpense(): BelongsTo
    {
        return $this->belongsTo(self::class, 'related_expense_id');
    }

    public function recoveries(): HasMany
    {
        return $this->hasMany(self::class, 'related_expense_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(AccAsset::class, 'acc_asset_id');
    }

    public function depreciationLine(): HasOne
    {
        return $this->hasOne(AccAssetDepreciationLine::class, 'acc_expense_id');
    }

    public static function entryRulesForType(string $type): array
    {
        return config('accounting.expense_entry_rules.'.$type, config('accounting.expense_entry_rules.opex', []));
    }

    public function isCashIn(): bool
    {
        return (float) $this->original_amount < 0;
    }

    public function displayReference(): ?string
    {
        $reference = trim((string) ($this->reference ?? ''));

        return $reference !== '' ? $reference : null;
    }

    public function linkedAssetId(): ?int
    {
        if ($this->relationLoaded('depreciationLine') && $this->depreciationLine !== null) {
            return (int) $this->depreciationLine->acc_asset_id;
        }

        if ($this->source === 'system') {
            $assetId = $this->depreciationLine()->value('acc_asset_id');
            if ($assetId !== null) {
                return (int) $assetId;
            }
        }

        if (is_string($this->source_ref) && preg_match('/^asset:(\d+):/', $this->source_ref, $matches)) {
            return (int) $matches[1];
        }

        if (preg_match('/Asset #(\d+)/', (string) $this->reference, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    public function isDepreciationReference(): bool
    {
        return $this->linkedAssetId() !== null
            && str_contains((string) $this->reference, 'Depreciation');
    }

    public function cashInOriginalExpenseId(): ?int
    {
        if (! $this->isCashIn() || ! $this->related_expense_id) {
            return null;
        }

        return (int) $this->related_expense_id;
    }

    /**
     * Reference text to show before the original-expense link on cash-in rows (index).
     */
    public function cashInReferenceText(): ?string
    {
        if (! $this->isCashIn()) {
            return null;
        }

        $ownRef = $this->displayReference();
        if ($this->relatedExpense !== null) {
            $parentRef = $this->relatedExpense->displayReference();

            return $parentRef ?? $ownRef;
        }

        return $ownRef;
    }

    public function expenseTypeKey(): string
    {
        return $this->category?->type ?? 'opex';
    }

    public function expenseTypeLabel(): string
    {
        $key = $this->expenseTypeKey();

        return config('accounting.expense_types.'.$key, ucfirst($key));
    }

    public function typeBadgeClass(): string
    {
        return match ($this->expenseTypeKey()) {
            'capex' => 'badge-blue',
            'deposit' => 'badge-amber',
            'tax' => 'badge-red',
            'transfer' => 'badge-green',
            'advance' => 'badge-blue',
            default => 'badge-blue',
        };
    }

    public function settlementLabel(): string
    {
        return config('accounting.expense_settlements.'.$this->settlement, $this->settlement ?? '');
    }

    /**
     * Plain-language conversion details for the expense show page.
     *
     * @return array{
     *     period_label: string,
     *     rate_line: ?string,
     *     formula_line: ?string,
     *     note: string,
     * }
     */
    public function conversionSummary(): array
    {
        $currency = strtoupper((string) $this->currency);
        $periodLabel = $this->period_month->format('F Y');
        $amountGbp = (float) $this->amount_gbp;
        $amountBdt = (float) $this->amount_bdt;
        $original = (float) $this->original_amount;

        $bdtPerGbp = match ($currency) {
            'BDT' => (float) $this->fx_rate,
            'GBP' => $amountGbp > 0 ? $amountBdt / $amountGbp : null,
            default => null,
        };

        $rateLine = $bdtPerGbp !== null && $bdtPerGbp > 0
            ? '1 GBP = '.number_format($bdtPerGbp, 6).' BDT'
            : null;

        $formulaLine = null;
        $note = '';

        if ($currency === 'GBP') {
            $note = 'You entered GBP. The GBP total is your original amount. The BDT figure uses the conversion rate for '.$periodLabel.'.';
            if ($rateLine !== null && $amountGbp > 0) {
                $formulaLine = number_format($amountGbp, 4).' GBP × '
                    .number_format($bdtPerGbp, 6)
                    .' = '.number_format($amountBdt, 4).' BDT';
            }
        } elseif ($currency === 'BDT') {
            $note = 'You entered BDT. GBP is calculated by dividing your amount by how many BDT equal 1 GBP for '.$periodLabel.'.';
            if ($rateLine !== null && $bdtPerGbp > 0) {
                $formulaLine = number_format($original, 2).' BDT ÷ '
                    .number_format($bdtPerGbp, 6)
                    .' = '.number_format($amountGbp, 4).' GBP';
            }
        } else {
            $note = 'Conversion uses the monthly rate stored for this expense ('.$periodLabel.').';
            if ((float) $this->fx_rate > 0) {
                $formulaLine = number_format($original, 2).' '.$currency.' ÷ '
                    .number_format((float) $this->fx_rate, 6)
                    .' = '.number_format($amountGbp, 4).' GBP';
            }
        }

        return [
            'period_label' => $periodLabel,
            'rate_line' => $rateLine,
            'formula_line' => $formulaLine,
            'note' => $note,
        ];
    }
}