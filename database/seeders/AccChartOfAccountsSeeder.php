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
    private const CHART_FILE = 'documents/Accounting/Chart_of_Accounts_5_Level_v2.xlsx';

    private const SKIP_SHEETS = ['Account Types', 'Source Mapping', 'Review Notes'];

    /** @var array<string, string> account_name => system_key */
    private const SYSTEM_KEYS_BY_ACCOUNT_NAME = [
        'PKCL Payable - BD Expenses' => 'pkcl_bd_expenses_payable',
        'PKCL Payable - UK Funding' => 'pkcl_loan_payable',
        'PKCL Loan Receivable' => 'pkcl_loan_receivable',
    ];

    /** Postable accounts deactivated after import (superseded by receivable workflow). */
    private const DEACTIVATE_ACCOUNT_CODES = [
        '500-001-001-001-002', // PKCL Payable - CEO Credit Card — use 100-002-002-003-* receivable + BPV/BRV
    ];

    /** @var array<string, string> Sheet name => default account_type */
    private const SHEET_TYPES = [
        'Assets' => 'asset',
        'Liabilities' => 'liability',
        'Income' => 'income',
        'Expenses' => 'expense',
    ];

    private const COL_CODE = 1;
    private const COL_LEVEL_START = 2;
    private const COL_LEVEL_END = 6;
    private const COL_LEVEL_NUMBER = 7;
    private const COL_TYPE = 8;
    private const COL_NORMAL_BALANCE = 9;
    private const COL_POSTABLE = 10;
    private const COL_CURRENCY_OFFICE = 11;
    private const COL_NOTE = 12;

    /** @var array<int, string> */
    private array $currentPath = ['', '', '', '', '', ''];

    /** @var array<string, int> map key => acc_accounts.id */
    private array $nodeIds = [];

    public function run(): void
    {
        $path = base_path(self::CHART_FILE);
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

            foreach ($book->getSheetNames() as $sheetName) {
                if (in_array($sheetName, self::SKIP_SHEETS, true)) {
                    continue;
                }

                $accountType = self::SHEET_TYPES[$sheetName] ?? null;
                if ($accountType === null) {
                    $this->command?->warn("Skipping unmapped sheet: {$sheetName}");

                    continue;
                }

                $sheet = $book->getSheetByName($sheetName);
                if (! $sheet) {
                    continue;
                }

                $this->currentPath = ['', '', '', '', '', ''];
                $this->importSheet($sheet, $sheetName, $accountType, $ukOffice, $bdOffice);
            }
        });

        if (self::DEACTIVATE_ACCOUNT_CODES !== []) {
            AccAccount::query()
                ->whereIn('account_code', self::DEACTIVATE_ACCOUNT_CODES)
                ->update(['is_active' => false, 'system_key' => null]);
        }

        $count = AccAccount::query()->count();
        $this->command?->info("Chart of accounts seeded: {$count} accounts from " . basename(self::CHART_FILE));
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
            for ($levelIndex = 1; $levelIndex <= 5; $levelIndex++) {
                $cell = trim((string) $sheet->getCellByColumnAndRow(self::COL_LEVEL_START - 1 + $levelIndex, $row)->getValue());
                if ($cell !== '') {
                    $this->currentPath[$levelIndex] = $cell;
                }
            }

            $level = (int) $sheet->getCellByColumnAndRow(self::COL_LEVEL_NUMBER, $row)->getValue();
            if ($level < 1) {
                for ($levelIndex = 5; $levelIndex >= 1; $levelIndex--) {
                    $raw = trim((string) $sheet->getCellByColumnAndRow(self::COL_LEVEL_START - 1 + $levelIndex, $row)->getValue());
                    if ($raw !== '') {
                        $level = $levelIndex;
                        break;
                    }
                }
            }

            if ($level < 1 || $level > 5) {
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

            $typeCell = trim((string) $sheet->getCellByColumnAndRow(self::COL_TYPE, $row)->getValue());
            $resolvedType = $this->resolveAccountType($typeCell, $accountType);

            $normalBalanceCell = strtolower(trim((string) $sheet->getCellByColumnAndRow(self::COL_NORMAL_BALANCE, $row)->getValue()));
            $normalBalance = in_array($normalBalanceCell, ['debit', 'credit'], true)
                ? $normalBalanceCell
                : AccAccount::defaultNormalBalance($resolvedType);

            $postable = strtolower(trim((string) $sheet->getCellByColumnAndRow(self::COL_POSTABLE, $row)->getValue()));
            $isGroup = ! str_starts_with($postable, 'yes') && ! str_starts_with($postable, 'auto');

            $note = trim((string) $sheet->getCellByColumnAndRow(self::COL_NOTE, $row)->getValue());
            $pathLabel = implode(' › ', $pathSegments);
            $officeCell = trim((string) $sheet->getCellByColumnAndRow(self::COL_CURRENCY_OFFICE, $row)->getValue());

            $officeId = $isGroup ? null : ($this->inferOfficeFromSheetCell($officeCell, $ukOffice, $bdOffice)
                ?? $this->inferOfficeId($pathLabel, $ukOffice, $bdOffice));

            $cashBankType = $this->inferCashBankType($resolvedType, $isGroup, $accountName, $pathLabel);

            if (! $isGroup && $cashBankType !== null && $officeId === null) {
                $officeId = (int) $ukOffice->id;
            }

            $accountCode = trim((string) $sheet->getCellByColumnAndRow(self::COL_CODE, $row)->getValue());
            if ($accountCode === '') {
                try {
                    $accountCode = acc_generate_account_code($parentId, $resolvedType);
                } catch (InvalidArgumentException $e) {
                    $this->command?->warn("Row {$row} {$sheetName} «{$accountName}»: {$e->getMessage()}");

                    continue;
                }
            } else {
                try {
                    AccAccount::parseAccountCode($accountCode);
                } catch (InvalidArgumentException $e) {
                    $this->command?->warn("Row {$row} {$sheetName} «{$accountName}»: invalid code «{$accountCode}»");

                    continue;
                }
            }

            try {
                $systemKey = self::SYSTEM_KEYS_BY_ACCOUNT_NAME[$accountName] ?? null;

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
                    'system_key' => $systemKey,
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

    private function inferOfficeFromSheetCell(string $cell, AccOffice $ukOffice, AccOffice $bdOffice): ?int
    {
        $value = strtolower(trim($cell));
        if ($value === 'uk') {
            return (int) $ukOffice->id;
        }
        if ($value === 'bd') {
            return (int) $bdOffice->id;
        }

        return null;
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
