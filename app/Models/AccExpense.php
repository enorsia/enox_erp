<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccExpense extends BaseModel
{
    protected $table = 'acc_expenses';

    protected $fillable = [
        'account_id',
        'expense_date',
        'amount',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'account_id' => 'integer',
            'expense_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(AccAccount::class, 'account_id');
    }
}
