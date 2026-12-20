<?php

namespace App\Models\Accounting;

use App\Models\BaseModel;
use App\Models\User;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccVoucher extends BaseModel
{
    use SoftDeletes;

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

    public function statusLogs()
    {
        return $this->hasMany(AccVoucherStatusLog::class, 'voucher_id')->orderBy('id');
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

    /** One-line direction for the status popup. */
    public function statusHint(): string
    {
        return match ($this->status) {
            'draft' => 'Submit this draft for approval, or cancel it. Nothing is written to the journal yet.',
            'submitted' => 'Approve posts it to the journal in one step. You can also reject or cancel.',
            'approved' => 'Post this voucher to the journal, or cancel it. (Normally approval already posted; use Post only if this voucher is stuck on approved.)',
            'rejected' => 'Correct it and submit again: return to draft, then submit. Earlier reject remarks stay on this voucher. Cancel needs a reason and cannot be submitted again.',
            default => '',
        };
    }

    /**
     * Next statuses allowed from the current one.
     *
     * @return list<array{status: string, label: string, tone: string, direction: string}>
     */
    public function statusChoices(): array
    {
        return match ($this->status) {
            'draft' => [
                [
                    'status' => 'cancelled',
                    'label' => 'Cancel',
                    'tone' => 'danger',
                    'needs_reason' => true,
                    'direction' => 'A reason is required. A cancelled voucher cannot be submitted again.',
                ],
                [
                    'status' => 'submitted',
                    'label' => 'Submit',
                    'tone' => 'primary',
                    'direction' => 'Send this draft for approval.',
                ],
            ],
            'submitted' => [
                [
                    'status' => 'rejected',
                    'label' => 'Reject',
                    'tone' => 'danger',
                    'needs_reason' => true,
                    'direction' => 'A reason is required. Return it to draft later and submit again. This remark is kept.',
                ],
                [
                    'status' => 'cancelled',
                    'label' => 'Cancel',
                    'tone' => 'neutral',
                    'needs_reason' => true,
                    'direction' => 'A reason is required. A cancelled voucher cannot be submitted again.',
                ],
                [
                    'status' => 'approved',
                    'label' => 'Approve & post',
                    'tone' => 'primary',
                    'direction' => 'Approve, create the journal entry, assign the voucher number, and lock the voucher.',
                ],
            ],
            'approved' => [
                [
                    'status' => 'cancelled',
                    'label' => 'Cancel',
                    'tone' => 'danger',
                    'needs_reason' => true,
                    'direction' => 'A reason is required. A cancelled voucher cannot be submitted again.',
                ],
                [
                    'status' => 'posted',
                    'label' => 'Post',
                    'tone' => 'primary',
                    'direction' => 'Copy the lines into the journal and lock this voucher.',
                ],
            ],
            'rejected' => [
                [
                    'status' => 'cancelled',
                    'label' => 'Cancel',
                    'tone' => 'danger',
                    'needs_reason' => true,
                    'direction' => 'A reason is required. A cancelled voucher cannot be submitted again.',
                ],
                [
                    'status' => 'draft',
                    'label' => 'Return to draft',
                    'tone' => 'primary',
                    'direction' => 'Send it back to draft so it can be edited.',
                ],
            ],
            default => [],
        };
    }
}