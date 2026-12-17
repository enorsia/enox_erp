<?php

namespace App\Models\Accounting;

use App\Models\BaseModel;

class AccJournalLine extends BaseModel
{
    public const UPDATED_AT = null;

    protected $table = 'acc_journal_lines';

    protected $fillable = [
        'journal_id',
        'line_number',
        'account_id',
        'office_id',
        'journal_date',
        'description',
        'debit_amount',
        'credit_amount',
        'debit_base_amount',
        'credit_base_amount',
    ];

    protected function casts(): array
    {
        return [
            'journal_id' => 'integer',
            'line_number' => 'integer',
            'account_id' => 'integer',
            'office_id' => 'integer',
            'journal_date' => 'date',
            'debit_amount' => 'string',
            'credit_amount' => 'string',
            'debit_base_amount' => 'string',
            'credit_base_amount' => 'string',
        ];
    }

    public function journal()
    {
        return $this->belongsTo(AccJournal::class, 'journal_id');
    }

    public function account()
    {
        return $this->belongsTo(AccAccount::class, 'account_id');
    }

    public function office()
    {
        return $this->belongsTo(AccOffice::class, 'office_id');
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new \RuntimeException('Journal lines are immutable.');
        });
        static::deleting(function () {
            throw new \RuntimeException('Journal lines are immutable.');
        });
    }
}