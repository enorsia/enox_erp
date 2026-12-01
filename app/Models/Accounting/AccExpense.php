<?php

namespace App\Models\Accounting;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        'notes',
        'source',
        'source_ref',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'period_month' => 'date',
            'original_amount' => 'decimal:2',
            'fx_rate' => 'decimal:6',
            'amount_gbp' => 'decimal:4',
            'amount_bdt' => 'decimal:4',
        ];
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
}