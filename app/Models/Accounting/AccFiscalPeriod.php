<?php

namespace App\Models\Accounting;

use App\Models\BaseModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccFiscalPeriod extends BaseModel
{
    protected $table = 'acc_fiscal_periods';

    protected $fillable = [
        'financial_year_id',
        'period_number',
        'name',
        'start_date',
        'end_date',
        'status',
        'closed_by',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'financial_year_id' => 'integer',
            'period_number' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'closed_by' => 'integer',
            'closed_at' => 'datetime',
        ];
    }

    public function financialYear()
    {
        return $this->belongsTo(AccFinancialYear::class, 'financial_year_id');
    }

    public function bdtExchangeRate()
    {
        return $this->hasOne(AccExchangeRate::class, 'fiscal_period_id')
            ->where('currency_code', AccExchangeRate::CURRENCY_BDT);
    }

    public function vouchers()
    {
        return $this->hasMany(AccVoucher::class, 'fiscal_period_id');
    }

    public function journals()
    {
        return $this->hasMany(AccJournal::class, 'fiscal_period_id');
    }

    /** Find the period that contains a voucher date (for vouchers and reports). */
    public static function findForDate(Carbon|string $date): ?self
    {
        $day = Carbon::parse($date)->toDateString();

        return self::query()
            ->whereDate('start_date', '<=', $day)
            ->whereDate('end_date', '>=', $day)
            ->first();
    }

  /**
     * Close this month. Runs checks, then sets status closed.
     *
     * @return array{ok: bool, message: string}
     */
    public function closePeriod(int $userId): array
    {
        $this->loadMissing('financialYear');

        if ($this->status !== 'open') {
            return ['ok' => false, 'message' => 'Only an open period can be closed.'];
        }

        if ($this->financialYear->status !== 'open') {
            return ['ok' => false, 'message' => 'The financial year is not open.'];
        }

        $earlierOpen = self::query()
            ->where('financial_year_id', $this->financial_year_id)
            ->where('period_number', '<', $this->period_number)
            ->where('status', 'open')
            ->exists();

        if ($earlierOpen) {
            return ['ok' => false, 'message' => 'Close earlier periods in this year first.'];
        }

        if (Schema::hasTable('acc_vouchers')) {
            $pending = DB::table('acc_vouchers')
                ->where('fiscal_period_id', $this->id)
                ->whereIn('status', ['draft', 'submitted', 'approved'])
                ->exists();

            if ($pending) {
                return ['ok' => false, 'message' => 'Post or cancel all draft, submitted or approved vouchers in this period first.'];
            }
        }

        $this->update([
            'status' => 'closed',
            'closed_by' => $userId,
            'closed_at' => now(),
        ]);

        return ['ok' => true, 'message' => $this->name . ' closed.'];
    }

    /** @return array{ok: bool, message: string} */
    public function reopenPeriod(int $userId): array
    {
        $this->loadMissing('financialYear');

        if ($this->status !== 'closed') {
            return ['ok' => false, 'message' => 'Only a closed period can be reopened.'];
        }

        if ($this->financialYear->status === 'closed') {
            return ['ok' => false, 'message' => 'Reopen the financial year before reopening a period.'];
        }

        $laterNotOpen = self::query()
            ->where('financial_year_id', $this->financial_year_id)
            ->where('period_number', '>', $this->period_number)
            ->where('status', '!=', 'open')
            ->exists();

        if ($laterNotOpen) {
            return ['ok' => false, 'message' => 'Reopen later periods first, or leave them locked/closed in order.'];
        }

        $this->update([
            'status' => 'open',
            'closed_by' => null,
            'closed_at' => null,
        ]);

        return ['ok' => true, 'message' => $this->name . ' reopened.'];
    }

    /** @return array{ok: bool, message: string} */
    public function lockPeriod(int $userId): array
    {
        if ($this->status !== 'closed') {
            return ['ok' => false, 'message' => 'Only a closed period can be locked.'];
        }

        $this->update([
            'status' => 'locked',
            'closed_by' => $userId,
            'closed_at' => now(),
        ]);

        return ['ok' => true, 'message' => $this->name . ' locked permanently.'];
    }
}