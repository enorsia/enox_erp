<?php

namespace Database\Seeders;

use App\Models\Accounting\AccAccount;
use App\Models\Accounting\AccOffice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

class AccChartOfAccountsSeeder extends Seeder
{
    private const SKIP_SHEETS = ['Account Types', 'Equity'];

    /** @var array<string, string> Sheet name => account_type */
    private const SHEET_TYPES = [
        'Assets' => 'asset',
        'Liabilities' => 'liability',
        'Income' => 'income',
        'Expenses' => 'expense',
    ];

    /** @var array<int, string> */
    private array $currentPath = ['', '', '', '', ''];

    /** @var array<string, int> map key => acc_accounts.id */
    private array $nodeIds = [];

    public function run(): void
    {
        $path = base_path('documents/Accounting/Final_Chart_of_Accounts.xlsx');
        if (! is_readable($path)) {
            $this->command?->error('Chart file not found: ' . $path);

            return;
        }

        $ukOffice = AccOffice::query()->where('code', 10001)->first();
        $bdOffice = AccOffice::query()->where('code', 10002)->first();

        if (! $ukOffice || ! $bdOffice) {
            $this->command?->warn('Offices missing — run AccOfficeSeeder first.');

            return;
        }

        $book = IOFactory::load($path);

        DB::transaction(function () use ($book, $ukOffice, $bdOffice) {
            Schema::disableForeignKeyConstraints();
            AccAccount::query()->delete();
            Schema::enableForeignKeyConstraints();

            $this->nodeIds = [];

            foreach (self::SHEET_TYPES as $sheetName => $accountType) {
                $sheet = $book->getSheetByName($sheetName);
                if (! $sheet) {
                    $this->command?->warn("Sheet missing: {$sheetName}");

                    continue;
                }

                $this->currentPath = ['', '', '', '', ''];
                $this->importSheet($sheet, $sheetName, $accountType, $ukOffice, $bdOffice);
            }
        });

        $count = AccAccount::query()->count();
        $this->command?->info("Chart of accounts seeded: {$count} accounts.");
    }

    private function importSheet(
        Worksheet $sheet,
        string $sheetName,
        string $accountType,
        AccOffice $ukOffice,
        AccOffice $bdOffice
    ): void {
        $highestRow = (int) $sheet->getHighestRow();

        for ($row = 2; $row <= $highestRow; $row++) {
            for ($levelIndex = 1; $levelIndex <= 4; $levelIndex++) {
                $cell = trim((string) $sheet->getCellByColumnAndRow(1 + $levelIndex, $row)->getValue());
                if ($cell !== '') {
                    $this->currentPath[$levelIndex] = $cell;
                }
            }

            $level = (int) $sheet->getCellByColumnAndRow(6, $row)->getValue();
            if ($level < 1) {
                for ($levelIndex = 4; $levelIndex >= 1; $levelIndex--) {
                    $raw = trim((string) $sheet->getCellByColumnAndRow(1 + $levelIndex, $row)->getValue());
                    if ($raw !== '') {
                        $level = $levelIndex;
                        break;
                    }
                }
            }

            if ($level < 1 || $level > 4) {
                continue;
            }

            $accountName = $this->currentPath[$level] ?? '';
            if ($accountName === '') {
                continue;
            }

            $pathSegments = [];
            for ($levelIndex = 1; $levelIndex <= $level; $levelIndex++) {
                $segment = $this->currentPath[$levelIndex] ?? '';
                if ($segment === '') {
                    continue 2;
                }
                $pathSegments[] = $segment;
            }

            $mapKey = $this->uniqueMapKey($sheetName, $pathSegments, $row);

            if (isset($this->nodeIds[$mapKey])) {
                continue;
            }

            $parentMapKey = $this->parentMapKey($sheetName, $pathSegments);
            $parentId = null;
            if ($level > 1) {
                if ($parentMapKey === null || ! isset($this->nodeIds[$parentMapKey])) {
                    $this->command?->warn("Skipping row {$row} on {$sheetName}: parent not found for {$accountName}");

                    continue;
                }
                $parentId = $this->nodeIds[$parentMapKey];
            }

            $typeCell = trim((string) $sheet->getCellByColumnAndRow(7, $row)->getValue());
            $resolvedType = $this->resolveAccountType($typeCell, $accountType);

            $normalBalanceCell = strtolower(trim((string) $sheet->getCellByColumnAndRow(8, $row)->getValue()));
            $normalBalance = in_array($normalBalanceCell, ['debit', 'credit'], true)
                ? $normalBalanceCell
                : AccAccount::defaultNormalBalance($resolvedType);

            $postable = strtolower(trim((string) $sheet->getCellByColumnAndRow(9, $row)->getValue()));
            $isGroup = ! str_starts_with($postable, 'yes') && ! str_starts_with($postable, 'auto');

            $note = trim((string) $sheet->getCellByColumnAndRow(11, $row)->getValue());
            $pathLabel = implode(' › ', $pathSegments);

            $officeId = $isGroup ? null : $this->inferOfficeId($pathLabel, $ukOffice, $bdOffice);
            $cashBankType = $this->inferCashBankType($resolvedType, $isGroup, $accountName, $pathLabel);

            if (! $isGroup && $cashBankType !== null && $officeId === null) {
                $officeId = (int) $ukOffice->id;
            }

            try {
                $accountCode = acc_generate_account_code($parentId, $resolvedType);
            } catch (InvalidArgumentException $e) {
                $this->command?->warn("Row {$row} {$sheetName} «{$accountName}»: {$e->getMessage()}");

                continue;
            }

            try {
                $account = AccAccount::query()->create([
                    'account_code' => $accountCode,
                    'account_name' => $accountName,
                    'parent_id' => $parentId,
                    'account_type' => $resolvedType,
                    'normal_balance' => $normalBalance,
                    'level' => $level,
                    'is_group' => $isGroup,
                    'cash_bank_type' => $cashBankType,
                    'office_id' => $officeId,
                    'description' => $note !== '' ? $note : null,
                    'is_active' => true,
                    'is_system' => false,
                ]);
            } catch (Throwable $e) {
                $this->command?->warn("Row {$row} {$sheetName} «{$accountName}»: {$e->getMessage()}");

                continue;
            }

            $this->nodeIds[$mapKey] = (int) $account->id;
        }
    }

    /**
     * @param  list<string>  $pathSegments
     */
    private function uniqueMapKey(string $sheetName, array $pathSegments, int $row): string
    {
        $base = $sheetName . '|' . implode("\0", $pathSegments);
        if (! isset($this->nodeIds[$base])) {
            return $base;
        }

        return $base . '|row:' . $row;
    }

    /**
     * @param  list<string>  $pathSegments
     */
    private function parentMapKey(string $sheetName, array $pathSegments): ?string
    {
        if (count($pathSegments) <= 1) {
            return null;
        }

        $parentSegments = array_slice($pathSegments, 0, -1);
        $base = $sheetName . '|' . implode("\0", $parentSegments);

        if (isset($this->nodeIds[$base])) {
            return $base;
        }

        foreach ($this->nodeIds as $key => $_id) {
            if (str_starts_with($key, $base . '|row:')) {
                return $key;
            }
        }

        return $base;
    }

    private function resolveAccountType(string $typeCell, string $fallback): string
    {
        $normalized = strtolower(trim($typeCell));

        return match ($normalized) {
            'asset' => 'asset',
            'liability' => 'liability',
            'income' => 'income',
            'expense' => 'expense',
            'equity', 'capital' => 'equity',
            default => $fallback,
        };
    }

    private function inferOfficeId(string $pathLabel, AccOffice $ukOffice, AccOffice $bdOffice): ?int
    {
        $path = strtolower($pathLabel);

        if (preg_match('/\buk\b| uk|uk /', $path)) {
            return (int) $ukOffice->id;
        }

        if (preg_match('/\bbd\b| bd|bd /', $path)) {
            return (int) $bdOffice->id;
        }

        return null;
    }

    private function inferCashBankType(
        string $accountType,
        bool $isGroup,
        string $accountName,
        string $pathLabel
    ): ?string {
        if ($isGroup || $accountType !== 'asset') {
            return null;
        }

        $haystack = strtolower($accountName . ' ' . $pathLabel);

        if (str_contains($haystack, 'cash in hand') || str_contains($haystack, 'petty cash')) {
            return 'cash';
        }

        if (str_contains($haystack, 'lloyds') || preg_match('/\bbank\b/', $haystack)) {
            return 'bank';
        }

        return null;
    }
}