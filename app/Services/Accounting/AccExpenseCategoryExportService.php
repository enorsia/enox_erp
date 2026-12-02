<?php

namespace App\Services\Accounting;

use App\Models\Accounting\AccExpenseCategory;
use App\Services\Exports\Async\OpenSpoutXlsxWriter;
use App\Services\Exports\Async\SpreadsheetWriterProfile;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AccExpenseCategoryExportService
{
    /** @var list<string> */
    private const HEADINGS = [
        'SL.',
        'Name',
        'Code',
        'Office',
        'Type',
        'Default settlement',
        'Parent code',
        'Parent name',
        'Is recurring',
        'Recurring amount',
        'Recurring currency',
        'Is system fed',
        'Active',
    ];

    /**
     * @param  list<AccExpenseCategory>  $categories
     */
    public function download(array $categories, string $filterSummary): BinaryFileResponse
    {
        $profile = SpreadsheetWriterProfile::accountingExpenseCategories(self::HEADINGS);
        $typeLabels = config('accounting.expense_types', []);
        $settlementLabels = config('accounting.expense_settlements', []);

        $tempPath = storage_path('app/temp/acc-expense-categories-'.uniqid('', true).'.xlsx');
        File::ensureDirectoryExists(dirname($tempPath));

        $writer = new OpenSpoutXlsxWriter($tempPath, $profile);
        $writer->writeHeader(self::HEADINGS, [
            'filter_summary' => $filterSummary,
        ]);

        $rows = [];
        $sl = 0;
        foreach ($categories as $category) {
            if (! $category->relationLoaded('parent') && $category->parent_id) {
                $category->loadMissing('parent');
            }

            $sl++;
            $typeKey = (string) $category->type;
            $settlementKey = (string) $category->default_settlement;

            $recurringAmount = $category->is_recurring && $category->recurring_amount !== null
                ? number_format((float) $category->recurring_amount, 2, '.', '')
                : '—';

            $rows[] = [
                $sl,
                (string) $category->name,
                (string) $category->code,
                (string) ($category->office?->name ?? '—'),
                (string) ($typeLabels[$typeKey] ?? $typeKey),
                (string) ($settlementLabels[$settlementKey] ?? $settlementKey),
                (string) ($category->parent?->code ?? '—'),
                (string) ($category->parent?->name ?? '—'),
                $category->is_recurring ? 'Yes' : 'No',
                $recurringAmount,
                filled($category->recurring_currency) ? (string) $category->recurring_currency : '—',
                $category->is_system_fed ? 'Yes' : 'No',
                $category->is_active ? 'Yes' : 'No',
            ];
        }

        $writer->writeRows($rows);
        $writer->close();

        $filename = 'Expense Categories '.now()->format('Y-m-d').'.xlsx';

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}