<?php

namespace App\Services\Accounting;

use App\Models\Accounting\AccAsset;
use App\Models\Accounting\AccAssetDepreciationLine;
use App\Models\Accounting\AccExpense;
use App\Models\Accounting\AccExpenseCategory;
use App\Models\Accounting\AccFxRate;
use App\Models\Accounting\AccOffice;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccAssetDepreciationService
{
    public function capitalize(AccExpense $expense, string $name, int $usefulLifeMonths, ?Carbon $depreciationStart = null): AccAsset
    {
        $expense->loadMissing('category');

        if ($expense->category->type !== 'capex') {
            throw ValidationException::withMessages([
                'category_id' => 'Only capital expenditure payments can be capitalized.',
            ]);
        }

        if ($expense->is_capitalized || $expense->acc_asset_id) {
            throw ValidationException::withMessages([
                'expense' => 'This payment is already capitalized.',
            ]);
        }

        if ((float) $expense->original_amount <= 0) {
            throw ValidationException::withMessages([
                'original_amount' => 'Capitalize only positive capex payments.',
            ]);
        }

        if ($usefulLifeMonths < 1 || $usefulLifeMonths > 600) {
            throw ValidationException::withMessages([
                'useful_life_months' => 'Useful life must be between 1 and 600 months.',
            ]);
        }

        $start = ($depreciationStart ?? $expense->expense_date->copy()->startOfMonth())->copy()->startOfMonth();
        $costGbp = (float) $expense->amount_gbp;
        $costBdt = (float) $expense->amount_bdt;
        $depreciableGbp = round($costGbp, 4);
        $depreciableBdt = round($costBdt, 4);
        $monthlyGbp = round($depreciableGbp / $usefulLifeMonths, 4);
        $monthlyBdt = round($depreciableBdt / $usefulLifeMonths, 4);

        return DB::transaction(function () use (
            $expense,
            $name,
            $usefulLifeMonths,
            $start,
            $costGbp,
            $costBdt,
            $monthlyGbp,
            $monthlyBdt,
            $depreciableGbp,
            $depreciableBdt,
        ): AccAsset {
            $asset = AccAsset::query()->create([
                'source_expense_id' => $expense->id,
                'acc_office_id' => $expense->category->acc_office_id,
                'name' => $name,
                'capitalized_amount_gbp' => number_format($costGbp, 4, '.', ''),
                'capitalized_amount_bdt' => number_format($costBdt, 4, '.', ''),
                'residual_value_gbp' => '0.0000',
                'useful_life_months' => $usefulLifeMonths,
                'depreciation_start' => $start->toDateString(),
                'monthly_amount_gbp' => number_format($monthlyGbp, 4, '.', ''),
                'monthly_amount_bdt' => number_format($monthlyBdt, 4, '.', ''),
                'accumulated_depreciation_gbp' => '0.0000',
                'accumulated_depreciation_bdt' => '0.0000',
                'nbv_gbp' => number_format($depreciableGbp, 4, '.', ''),
                'nbv_bdt' => number_format($depreciableBdt, 4, '.', ''),
                'status' => 'active',
            ]);

            $this->buildSchedule($asset);

            $expense->update([
                'is_capitalized' => true,
                'acc_asset_id' => $asset->id,
            ]);

            return $asset;
        });
    }

    public function buildSchedule(AccAsset $asset): void
    {
        AccAssetDepreciationLine::query()->where('acc_asset_id', $asset->id)->where('status', 'pending')->delete();

        $lines = [];
        $period = $asset->depreciation_start->copy()->startOfMonth();
        $remainingGbp = (float) $asset->capitalized_amount_gbp - (float) $asset->residual_value_gbp;
        $remainingBdt = (float) $asset->capitalized_amount_bdt;
        $postedGbp = (float) $asset->accumulated_depreciation_gbp;
        $postedBdt = (float) $asset->accumulated_depreciation_bdt;
        $remainingGbp -= $postedGbp;
        $remainingBdt -= $postedBdt;

        $monthsLeft = $asset->useful_life_months - $asset->depreciationLines()->where('status', 'posted')->count();
        $baseGbp = (float) $asset->monthly_amount_gbp;
        $baseBdt = (float) $asset->monthly_amount_bdt;

        for ($i = 0; $i < $monthsLeft; $i++) {
            $isLast = $i === $monthsLeft - 1;
            $amountGbp = $isLast ? round($remainingGbp, 4) : $baseGbp;
            $amountBdt = $isLast ? round($remainingBdt, 4) : $baseBdt;
            $remainingGbp -= $amountGbp;
            $remainingBdt -= $amountBdt;

            if (AccAssetDepreciationLine::query()
                ->where('acc_asset_id', $asset->id)
                ->whereDate('period_month', $period)
                ->exists()) {
                $period->addMonth();
                continue;
            }

            $lines[] = [
                'acc_asset_id' => $asset->id,
                'period_month' => $period->toDateString(),
                'amount_gbp' => number_format($amountGbp, 4, '.', ''),
                'amount_bdt' => number_format($amountBdt, 4, '.', ''),
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $period->addMonth();
        }

        if ($lines !== []) {
            AccAssetDepreciationLine::query()->insert($lines);
        }
    }

    /**
     * @return array{posted: int, skipped: int}
     */
    public function postDepreciationForPeriod(Carbon $period, ?int $officeId = null): array
    {
        $period = $period->copy()->startOfMonth();
        $posted = 0;
        $skipped = 0;

        $query = AccAssetDepreciationLine::query()
            ->with(['asset.sourceExpense'])
            ->where('status', 'pending')
            ->whereDate('period_month', $period)
            ->whereHas('asset', function ($q) use ($officeId): void {
                $q->where('status', 'active');
                if ($officeId) {
                    $q->where('acc_office_id', $officeId);
                }
            });

        DB::transaction(function () use ($query, $period, &$posted, &$skipped): void {
            foreach ($query->get() as $line) {
                $asset = $line->asset;
                $sourceRef = 'asset:'.$asset->id.':'.$period->format('Y-m');

                if (AccExpense::query()->where('source_ref', $sourceRef)->exists()) {
                    $skipped++;
                    $line->update(['status' => 'skipped']);

                    continue;
                }

                $category = $this->resolveDepreciationCategory($asset->acc_office_id);
                $expenseDate = $period->copy()->endOfMonth()->toDateString();
                $bdtRate = AccFxRate::query()
                    ->where('currency', 'BDT')
                    ->whereDate('period_month', $period)
                    ->value('units_per_gbp');

                if ($bdtRate === null) {
                    throw ValidationException::withMessages([
                        'period' => 'No BDT conversion rate for '.$period->format('F Y').'. Add it under Conversion Rates first.',
                    ]);
                }

                $amountGbp = (float) $line->amount_gbp;
                $amountBdt = (float) $line->amount_bdt;

                $expense = AccExpense::query()->create([
                    'category_id' => $category->id,
                    'expense_date' => $expenseDate,
                    'period_month' => $period->toDateString(),
                    'original_amount' => number_format($amountGbp, 2, '.', ''),
                    'currency' => 'GBP',
                    'fx_rate' => '1.000000',
                    'amount_gbp' => number_format($amountGbp, 4, '.', ''),
                    'amount_bdt' => number_format($amountBdt, 4, '.', ''),
                    'settlement' => 'cash_out',
                    'payment_method' => null,
                    'reference' => 'Depreciation · Asset #'.$asset->id,
                    'notes' => 'System depreciation for asset: '.$asset->name,
                    'source' => 'system',
                    'source_ref' => $sourceRef,
                    'created_by' => Auth::id(),
                ]);

                $line->update([
                    'status' => 'posted',
                    'acc_expense_id' => $expense->id,
                ]);

                $accumGbp = round((float) $asset->accumulated_depreciation_gbp + $amountGbp, 4);
                $accumBdt = round((float) $asset->accumulated_depreciation_bdt + $amountBdt, 4);
                $nbvGbp = round((float) $asset->capitalized_amount_gbp - $accumGbp, 4);
                $nbvBdt = round((float) $asset->capitalized_amount_bdt - $accumBdt, 4);

                $status = $nbvGbp <= 0.0001 ? 'fully_depreciated' : 'active';

                $asset->update([
                    'accumulated_depreciation_gbp' => number_format($accumGbp, 4, '.', ''),
                    'accumulated_depreciation_bdt' => number_format($accumBdt, 4, '.', ''),
                    'nbv_gbp' => number_format(max(0, $nbvGbp), 4, '.', ''),
                    'nbv_bdt' => number_format(max(0, $nbvBdt), 4, '.', ''),
                    'status' => $status,
                ]);

                $posted++;
            }
        });

        return ['posted' => $posted, 'skipped' => $skipped];
    }

    public function resolveDepreciationCategory(int $accOfficeId): AccExpenseCategory
    {
        $name = config('accounting.depreciation_system_category_name', 'Depreciation expense (system)');

        $existing = AccExpenseCategory::query()
            ->where('acc_office_id', $accOfficeId)
            ->where('name', $name)
            ->where('is_system_fed', true)
            ->where('type', 'opex')
            ->first();

        if ($existing) {
            return $existing;
        }

        $code = AccExpenseCategory::generateNextCode($accOfficeId);

        return AccExpenseCategory::query()->create([
            'acc_office_id' => $accOfficeId,
            'parent_id' => null,
            'name' => $name,
            'code' => $code,
            'sort' => 9999,
            'type' => 'opex',
            'default_settlement' => 'cash_out',
            'is_system_fed' => true,
            'is_active' => true,
        ]);
    }
}