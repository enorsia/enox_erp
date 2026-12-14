<?php

namespace App\Models\Accounting;

use App\Models\BaseModel;
use App\Models\User;

class AccVoucherAttachment extends BaseModel
{
    public const UPDATED_AT = null;

    protected $table = 'acc_voucher_attachments';

    protected $fillable = [
        'voucher_id',
        'file_name',
        'file_path',
        'mime_type',
        'file_size',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'voucher_id' => 'integer',
            'file_size' => 'integer',
            'uploaded_by' => 'integer',
        ];
    }

    public function voucher()
    {
        return $this->belongsTo(AccVoucher::class, 'voucher_id');
    }

    public function uploadedByUser()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}