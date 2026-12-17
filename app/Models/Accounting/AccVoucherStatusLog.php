<?php

namespace App\Models\Accounting;

use App\Models\BaseModel;
use App\Models\User;

class AccVoucherStatusLog extends BaseModel
{
    public const UPDATED_AT = null;

    protected $table = 'acc_voucher_status_logs';

    protected $fillable = [
        'voucher_id',
        'from_status',
        'to_status',
        'reason',
        'changed_by',
    ];

    protected function casts(): array
    {
        return [
            'voucher_id' => 'integer',
            'changed_by' => 'integer',
        ];
    }

    public function voucher()
    {
        return $this->belongsTo(AccVoucher::class, 'voucher_id');
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
