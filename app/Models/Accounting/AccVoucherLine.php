<?php

namespace App\Models\Accounting;

use App\Models\BaseModel;

class AccVoucherLine extends BaseModel
{
    protected $table = 'acc_voucher_lines';

    protected $fillable = [
        'voucher_id',
        'line_number',
        'account_id',
        'description',
        'debit_amount',
        'credit_amount',
        'debit_base_amount',
        'credit_base_amount',
        'is_system_generated',
    ];

    protected function casts(): array
    {
        return [
            'voucher_id' => 'integer',
            'line_number' => 'integer',
            'account_id' => 'integer',
            'debit_amount' => 'string',
            'credit_amount' => 'string',
            'debit_base_amount' => 'string',
            'credit_base_amount' => 'string',
            'is_system_generated' => 'boolean',
        ];
    }

    public function voucher()
    {
        return $this->belongsTo(AccVoucher::class, 'voucher_id');
    }

    public function account()
    {
        return $this->belongsTo(AccAccount::class, 'account_id');
    }
}