<?php

namespace App\Models\Accounting;

use App\Models\BaseModel;
use App\Models\User;

class AccVoucher extends BaseModel
{
    protected $table = 'acc_vouchers';

    protected $fillable = [
        'voucher_type_id',
        'office_id',
        'financial_year_id',
        'fiscal_period_id',
        'voucher_number',
        'voucher_date',
        'currency_code',
        'exchange_rate_to_gbp',
        'cash_bank_account_id',
        'to_cash_bank_account_id',
        'narration',
        'reference_number',
        'status',
        'reverses_voucher_id',
        'journal_id',
        'created_by',
        'submitted_by',
        'approved_by',
        'posted_by',
        'submitted_at',
        'approved_at',
        'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'voucher_type_id' => 'integer',
            'office_id' => 'integer',
            'financial_year_id' => 'integer',
            'fiscal_period_id' => 'integer',
            'voucher_date' => 'date',
            'exchange_rate_to_gbp' => 'string',
            'cash_bank_account_id' => 'integer',
            'to_cash_bank_account_id' => 'integer',
            'reverses_voucher_id' => 'integer',
            'journal_id' => 'integer',
            'created_by' => 'integer',
            'submitted_by' => 'integer',
            'approved_by' => 'integer',
            'posted_by' => 'integer',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'posted_at' => 'datetime',
        ];
    }

    public function voucherType()
    {
        return $this->belongsTo(AccVoucherType::class, 'voucher_type_id');
    }

    public function office()
    {
        return $this->belongsTo(AccOffice::class, 'office_id');
    }

    public function financialYear()
    {
        return $this->belongsTo(AccFinancialYear::class, 'financial_year_id');
    }

    public function fiscalPeriod()
    {
        return $this->belongsTo(AccFiscalPeriod::class, 'fiscal_period_id');
    }

    public function cashBankAccount()
    {
        return $this->belongsTo(AccAccount::class, 'cash_bank_account_id');
    }

    public function toCashBankAccount()
    {
        return $this->belongsTo(AccAccount::class, 'to_cash_bank_account_id');
    }

    public function journal()
    {
        return $this->belongsTo(AccJournal::class, 'journal_id');
    }

    public function reversesVoucher()
    {
        return $this->belongsTo(self::class, 'reverses_voucher_id');
    }

    public function reversalVoucher()
    {
        return $this->hasOne(self::class, 'reverses_voucher_id');
    }

    public function lines()
    {
        return $this->hasMany(AccVoucherLine::class, 'voucher_id')->orderBy('line_number');
    }

    public function attachments()
    {
        return $this->hasMany(AccVoucherAttachment::class, 'voucher_id');
    }

    public function createdByUser()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submittedByUser()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approvedByUser()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function postedByUser()
    {
        return $this->belongsTo(User::class, 'posted_by');
    }
}