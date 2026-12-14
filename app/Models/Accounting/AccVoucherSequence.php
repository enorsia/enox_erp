<?php

namespace App\Models\Accounting;

use App\Models\BaseModel;

class AccVoucherSequence extends BaseModel
{
    protected $table = 'acc_voucher_sequences';

    protected $fillable = [
        'office_id',
        'financial_year_id',
        'voucher_type_id',
        'last_number',
    ];

    protected function casts(): array
    {
        return [
            'office_id' => 'integer',
            'financial_year_id' => 'integer',
            'voucher_type_id' => 'integer',
            'last_number' => 'integer',
        ];
    }

    public function office()
    {
        return $this->belongsTo(AccOffice::class, 'office_id');
    }

    public function financialYear()
    {
        return $this->belongsTo(AccFinancialYear::class, 'financial_year_id');
    }

    public function voucherType()
    {
        return $this->belongsTo(AccVoucherType::class, 'voucher_type_id');
    }
}