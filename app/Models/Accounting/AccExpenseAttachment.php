<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class AccExpenseAttachment extends Model
{
    protected $table = 'acc_expense_attachments';

    protected $fillable = [
        'acc_expense_id',
        'path',
        'original_name',
        'size',
    ];

    public function expense(): BelongsTo
    {
        return $this->belongsTo(AccExpense::class, 'acc_expense_id');
    }

    public function deleteFile(): void
    {
        if ($this->path && Storage::disk('local')->exists($this->path)) {
            Storage::disk('local')->delete($this->path);
        }
    }
}