<?php

namespace App\Models\Accounting;

use App\Models\BaseModel;

class AccVoucherType extends BaseModel
{
    protected $table = 'acc_voucher_types';

    protected $fillable = [
        'code',
        'name',
        'group_code',
        'prefix',
        'is_active',
        'is_system',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_system' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function vouchers()
    {
        return $this->hasMany(AccVoucher::class, 'voucher_type_id');
    }

    public function sequences()
    {
        return $this->hasMany(AccVoucherSequence::class, 'voucher_type_id');
    }

    /** @return array{ok: bool, message: string} */
    public function toggleActive(): array
    {
        $this->is_active = ! $this->is_active;
        $this->save();

        $state = $this->is_active ? 'activated' : 'deactivated';

        return ['ok' => true, 'message' => $this->name . ' ' . $state . '.'];
    }
}