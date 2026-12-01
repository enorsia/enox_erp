<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccAsset extends Model
{
    protected $table = 'acc_assets';

    protected $fillable = [
        'source_expense_id',
        'acc_office_id',
        'name',
        'capitalized_amount_gbp',
        'capitalized_amount_bdt',
        'residual_value_gbp',
        'useful_life_months',
        'depreciation_start',
        'monthly_amount_gbp',
        'monthly_amount_bdt',
        'accumulated_depreciation_gbp',
        'accumulated_depreciation_bdt',
        'nbv_gbp',
        'nbv_bdt',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'depreciation_start' => 'date',
            'capitalized_amount_gbp' => 'decimal:4',
            'capitalized_amount_bdt' => 'decimal:4',
            'residual_value_gbp' => 'decimal:4',
            'monthly_amount_gbp' => 'decimal:4',
            'monthly_amount_bdt' => 'decimal:4',
            'accumulated_depreciation_gbp' => 'decimal:4',
            'accumulated_depreciation_bdt' => 'decimal:4',
            'nbv_gbp' => 'decimal:4',
            'nbv_bdt' => 'decimal:4',
        ];
    }

    public function sourceExpense(): BelongsTo
    {
        return $this->belongsTo(AccExpense::class, 'source_expense_id');
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(AccOffice::class, 'acc_office_id');
    }

    public function depreciationLines(): HasMany
    {
        return $this->hasMany(AccAssetDepreciationLine::class, 'acc_asset_id');
    }
}