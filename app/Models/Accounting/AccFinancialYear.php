<?php

namespace App\Models\Accounting;

use App\Models\BaseModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Throwable;

class AccFinancialYear extends BaseModel
{
    protected $table = 'acc_financial_years';

    protected $fillable = [
        'name',
        'year_label',
        'start_date',
        'end_date',
        'status',
        'closed_by',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'closed_by' => 'integer',
            'closed_at' => 'datetime',
        ];
    }

    public function periods()
    {
        return $this->hasMany(AccFiscalPeriod::class, 'financial_year_id')->orderBy('period_number');
    }

    public function vouchers()
    {
        return $this->hasMany(AccVoucher::class, 'financial_year_id');
    }

    public function journals()
    {
        return $this->hasMany(AccJournal::class, 'financial_year_id');
    }

    public function voucherSequences()
    {
        return $this->hasMany(AccVoucherSequence::class, 'financial_year_id');
    }

    /**
     * Create one financial year and its 12 monthly periods (October–September).
     *
     * @throws InvalidArgumentException
     * @throws Throwable
     */
    public static function createWithPeriods(string $startDate): self
    {
        $start = Carbon::parse($startDate)->startOfDay();

        if ((int) $start->month !== 10 || (int) $start->day !== 1) {
            throw new InvalidArgumentException('Financial year must start on 1 October.');
        }

        $end = $start->copy()->addYear()->subDay();

        $overlap = static::query()
            ->where('start_date', '<=', $end)
            ->where('end_date', '>=', $start)
            ->exists();

        if ($overlap) {
            throw new InvalidArgumentException('This date range overlaps an existing financial year.');
        }

        $latest = static::query()->orderByDesc('end_date')->first();

        if ($latest && $latest->end_date->copy()->addDay()->toDateString() !== $start->toDateString()) {
            throw new InvalidArgumentException(
                'There must be no gap: the new year must start the day after ' . $latest->name . ' ends (' . $latest->end_date->format('j F Y') . ').'
            );
        }

        $startYear = (int) $start->year;
        $endYear = (int) $end->year;
        $name = 'FY ' . $startYear . '–' . $endYear;
        $yearLabel = (string) $startYear;

        return DB::transaction(function () use ($start, $end, $name, $yearLabel) {
            $year = static::query()->create([
                'name' => $name,
                'year_label' => $yearLabel,
                'start_date' => $start,
                'end_date' => $end,
                'status' => 'open',
            ]);

            for ($n = 1; $n <= 12; $n++) {
                $periodStart = $start->copy()->addMonths($n - 1);
                $periodEnd = $periodStart->copy()->endOfMonth();

                AccFiscalPeriod::query()->create([
                    'financial_year_id' => $year->id,
                    'period_number' => $n,
                    'name' => $periodStart->format('F Y'),
                    'start_date' => $periodStart,
                    'end_date' => $periodEnd,
                    'status' => 'open',
                ]);
            }

            return $year->load('periods');
        });
    }

    /** Suggested start date for the next year (1 Oct after the latest year, or next upcoming Oct 1). */
    public static function suggestedNextStartDate(): string
    {
        $latest = static::query()->orderByDesc('end_date')->first();

        if ($latest) {
            return $latest->end_date->copy()->addDay()->toDateString();
        }

        $today = Carbon::today();
        $octoberFirst = Carbon::create($today->year, 10, 1);

        if ($today->lt($octoberFirst)) {
            return $octoberFirst->copy()->subYear()->toDateString();
        }

        return $octoberFirst->toDateString();
    }

    /** @return array{ok: bool, message: string} */
    public function closeYear(int $userId): array
    {
        if ($this->status !== 'open') {
            return ['ok' => false, 'message' => 'This financial year is already closed.'];
        }

        $openPeriod = $this->periods()->where('status', 'open')->exists();

        if ($openPeriod) {
            return ['ok' => false, 'message' => 'Close all 12 periods before closing the year.'];
        }

        if (Schema::hasTable('acc_journals')) {
            $officesWithActivity = DB::table('acc_journals')
                ->where('financial_year_id', $this->id)
                ->where('source_type', '!=', 'year_end_close')
                ->distinct()
                ->pluck('office_id');

            foreach ($officesWithActivity as $officeId) {
                $hasClose = DB::table('acc_journals')
                    ->where('financial_year_id', $this->id)
                    ->where('office_id', $officeId)
                    ->where('source_type', 'year_end_close')
                    ->exists();

                if (! $hasClose) {
                    return ['ok' => false, 'message' => 'Year-end closing journal is missing for an office that has activity this year.'];
                }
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
    public function reopenYear(int $userId): array
    {
        if ($this->status !== 'closed') {
            return ['ok' => false, 'message' => 'Only a closed year can be reopened.'];
        }

        if (Schema::hasTable('acc_journals')) {
            $hasClose = DB::table('acc_journals')
                ->where('financial_year_id', $this->id)
                ->where('source_type', 'year_end_close')
                ->exists();

            if ($hasClose) {
                return ['ok' => false, 'message' => 'Reverse all year-end closing journals before reopening this year.'];
            }
        }

        $this->update([
            'status' => 'open',
            'closed_by' => null,
            'closed_at' => null,
        ]);

        return ['ok' => true, 'message' => $this->name . ' reopened.'];
    }

    /** Lock every closed period in the year and mark the year closed (for historical years). */
    public function lockYear(int $userId): array
    {
        if ($this->status !== 'closed') {
            return ['ok' => false, 'message' => 'Close the year before locking it.'];
        }

        DB::transaction(function () use ($userId) {
            $this->periods()->where('status', 'closed')->update([
                'status' => 'locked',
                'closed_by' => $userId,
                'closed_at' => now(),
            ]);
        });

        return ['ok' => true, 'message' => $this->name . ' and its closed periods are now locked.'];
    }
}