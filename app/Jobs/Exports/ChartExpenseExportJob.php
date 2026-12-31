<?php

namespace App\Jobs\Exports;

use App\Exports\AccExpenseExport;
use App\Exports\AccExpenseSummaryDetailsExport;
use App\Exports\AccExpenseSummaryExport;
use App\Jobs\Exports\Concerns\HandlesExportFailures;
use App\Models\AccAccount;
use App\Models\AccExpense;
use App\Models\UserExport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ChartExpenseExportJob implements ShouldQueue
{
    use Dispatchable, HandlesExportFailures, InteractsWithQueue, Queueable;

    public int $timeout = 300;

    public int $tries = 1;

    public function __construct(public int $exportId) {}

    public function handle(): void
    {
        $export = UserExport::query()->find($this->exportId);

        if (! $export || ! $export->isActive()) {
            return;
        }

        $export->update([
            'status' => UserExport::STATUS_PROCESSING,
            'started_at' => now(),
            'progress' => 10,
        ]);

        try {
            $accounts = AccAccount::treeList();
            $filters = $export->filters['query'] ?? [];
            $isSummary = $export->type === UserExport::TYPE_CHART_EXPENSE_SUMMARY;
            $isSummaryDetails = $export->type === UserExport::TYPE_CHART_EXPENSE_SUMMARY_DETAILS;
            $expenses = ($isSummary || $isSummaryDetails)
                ? AccExpense::summaryRows($filters, $accounts)
                : AccExpense::filtered($filters, $accounts)
                    ->reorder()
                    ->orderBy('expense_date')
                    ->orderBy('id')
                    ->get(['id', 'account_id', 'expense_date', 'amount', 'note', 'is_published']);

            $export->update([
                'progress' => 40,
                'total_rows' => $expenses->count(),
            ]);
            $folder = $isSummaryDetails
                ? 'exports/chart-expense-summary-details/'
                : ($isSummary ? 'exports/chart-expense-summaries/' : 'exports/chart-expenses/');
            $relativePath = $folder . $export->user_id . '/' . $export->id . '.xlsx';
            Storage::makeDirectory(dirname($relativePath));
            $fullPath = Storage::path($relativePath);

            $writer = $isSummaryDetails
                ? new AccExpenseSummaryDetailsExport($accounts, $expenses)
                : ($isSummary
                    ? new AccExpenseSummaryExport($accounts, $expenses)
                    : new AccExpenseExport($accounts, $expenses));
            $writer->store($fullPath);

            $export->refresh();
            if ($export->status === UserExport::STATUS_CANCELLED) {
                if (is_file($fullPath)) {
                    unlink($fullPath);
                }

                return;
            }

            $export->update([
                'status' => UserExport::STATUS_COMPLETED,
                'progress' => 100,
                'processed_rows' => $expenses->count(),
                'file_path' => $relativePath,
                'file_size' => Storage::size($relativePath),
                'sheet_count' => 1,
                'completed_at' => now(),
                'expires_at' => now()->addHours((int) config('exports.file_ttl_hours', 24)),
            ]);
        } catch (Throwable $e) {
            $this->notifyExportFailure($export, $e);

            throw $e;
        }
    }

    public function failed(?Throwable $e): void
    {
        $export = UserExport::query()->find($this->exportId);

        if (! $export || $export->status === UserExport::STATUS_COMPLETED) {
            return;
        }

        if ($e) {
            $this->persistPermanentExportFailure($export, $e);
        }
    }
}
