<?php

namespace App\Models\Accounting;

use App\Models\BaseModel;
use App\Models\User;

class AccJournal extends BaseModel
{
    public const UPDATED_AT = null;

    protected $table = 'acc_journals';

    protected $fillable = [
        'journal_number',
        'office_id',
        'financial_year_id',
        'fiscal_period_id',
        'journal_date',
        'currency_code',
        'exchange_rate_to_gbp',
        'source_type',
        'source_id',
        'narration',
        'reference_number',
        'reverses_journal_id',
        'posted_by',
        'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'office_id' => 'integer',
            'financial_year_id' => 'integer',
            'fiscal_period_id' => 'integer',
            'journal_date' => 'date',
            'exchange_rate_to_gbp' => 'string',
            'source_id' => 'integer',
            'reverses_journal_id' => 'integer',
            'posted_by' => 'integer',
            'posted_at' => 'datetime',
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

    public function fiscalPeriod()
    {
        return $this->belongsTo(AccFiscalPeriod::class, 'fiscal_period_id');
    }

    public function lines()
    {
        return $this->hasMany(AccJournalLine::class, 'journal_id')->orderBy('line_number');
    }

    public function voucher()
    {
        return $this->hasOne(AccVoucher::class, 'journal_id');
    }

    public function reversesJournal()
    {
        return $this->belongsTo(self::class, 'reverses_journal_id');
    }

    public function reversedByJournal()
    {
        return $this->hasOne(self::class, 'reverses_journal_id');
    }

    public function postedByUser()
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new \RuntimeException('Journals are immutable.');
        });
        static::deleting(function () {
            throw new \RuntimeException('Journals are immutable.');
        });
    }
}