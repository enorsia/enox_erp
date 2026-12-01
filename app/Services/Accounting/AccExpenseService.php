<?php

namespace App\Services\Accounting;

use App\Models\Accounting\AccExpense;
use App\Models\Accounting\AccExpenseAttachment;
use App\Models\Accounting\AccFxRate;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccExpenseService
{
    /**
     * @return array{period_month: string, fx_rate: string, amount_gbp: string, amount_bdt: string}
     */
    public function computeAmounts(string $currency, float|string $originalAmount, string $expenseDate): array
    {
        $currency = strtoupper($currency);
        $date = Carbon::parse($expenseDate);
        $period = $date->copy()->startOfMonth();
        $original = (float) $originalAmount;

        $bdtRate = AccFxRate::query()
            ->where('currency', 'BDT')
            ->whereDate('period_month', $period)
            ->value('units_per_gbp');

        if ($bdtRate === null) {
            throw ValidationException::withMessages([
                'expense_date' => 'No BDT conversion rate for '.$period->format('F Y').'. Add it under Conversion Rates first.',
            ]);
        }

        if ($currency === 'GBP') {
            $fxRate = '1.000000';
            $amountGbp = round($original, 4);
        } else {
            $fxRate = AccFxRate::query()
                ->where('currency', $currency)
                ->whereDate('period_month', $period)
                ->value('units_per_gbp');

            if ($fxRate === null) {
                throw ValidationException::withMessages([
                    'currency' => "No FX rate for {$currency} in ".$period->format('F Y').'.',
                ]);
            }

            $amountGbp = round($original / (float) $fxRate, 4);
        }

        $amountBdt = $currency === 'BDT'
            ? round($original, 4)
            : round($amountGbp * (float) $bdtRate, 4);

        return [
            'period_month' => $period->toDateString(),
            'fx_rate' => (string) $fxRate,
            'amount_gbp' => number_format($amountGbp, 4, '.', ''),
            'amount_bdt' => number_format($amountBdt, 4, '.', ''),
        ];
    }

    public function storeAttachments(AccExpense $expense, Request $request): void
    {
        if (! $request->hasFile('attachments')) {
            return;
        }

        foreach ($request->file('attachments') as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $name = Str::uuid()->toString().'_'.preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
            $path = $file->storeAs('accounting/expenses/'.$expense->id, $name, 'local');

            AccExpenseAttachment::query()->create([
                'acc_expense_id' => $expense->id,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
            ]);
        }
    }

    public function deleteAttachment(AccExpenseAttachment $attachment): void
    {
        $attachment->deleteFile();
        $attachment->delete();
    }
}