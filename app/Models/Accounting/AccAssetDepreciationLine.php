<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccAssetDepreciationLine extends Model
{
    protected $table = 'acc_asset_depreciation_lines';

    protected $fillable = [
        'acc_asset_id',
        'period_month',
        'amount_gbp',
        'amount_bdt',
        'acc_expense_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'period_month' => 'date',
            'amount_gbp' => 'decimal:4',
            'amount_bdt' => 'decimal:4',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(AccAsset::class, 'acc_asset_id');
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(AccExpense::class, 'acc_expense_id');
    }
}