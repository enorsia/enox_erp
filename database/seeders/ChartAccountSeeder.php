<?php

namespace Database\Seeders;

use App\Models\ChartAccount;
use Illuminate\Database\Seeder;
use ZipArchive;

class ChartAccountSeeder extends Seeder
{
    private const FILE = 'documents/accounting/Expenses.xlsx';

    public function run(): void
    {
        if (ChartAccount::query()->exists()) {
            return;
        }

        $path = base_path(self::FILE);
        if (! is_readable($path)) {
            $this->command?->error('Account file not found: ' . $path);

            return;
        }

        $rows = $this->readExtendedSheet($path);
        $level1 = null;
        $level2 = null;
        $level3 = null;
        $created = [];

        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $depth = $this->depthFromStyle((int) $row['style'], $level3 !== null);

            if ($depth === 1) {
                $level1 = $this->create($name, null, 1);
                $level2 = null;
                $level3 = null;
                $created[] = $level1;
                continue;
            }

            if ($depth === 2) {
                $level2 = $this->create($name, $level1?->id, 2);
                $level3 = null;
                $created[] = $level2;
                continue;
            }

            if ($depth === 3 && in_array((int) $row['style'], [9, 24], true)) {
                $level3 = $this->create($name, $level2?->id ?? $level1?->id, 3);
                $created[] = $level3;
                continue;
            }

            $parent = $level3 ?? $level2 ?? $level1;
            $created[] = $this->create($name, $parent?->id, ($parent?->level ?? 0) + 1);
        }

        foreach ($created as $item) {
            $item->update(['is_posting' => ! $item->children()->exists()]);
        }
    }

    private function depthFromStyle(int $style, bool $hasLevel3): int
    {
        if ($style === 2) {
            return 1;
        }

        if (in_array($style, [3, 8, 10, 11, 16, 20, 22], true)) {
            return 2;
        }

        if (in_array($style, [9, 24], true)) {
            return 3;
        }

        return $hasLevel3 ? 4 : 3;
    }

    private function create(string $name, ?int $parentId, int $level): ChartAccount
    {
        return ChartAccount::create([
            'name' => $name,
            'parent_id' => $parentId,
            'level' => $level,
            'is_posting' => false,
        ]);
    }

    /**
     * @return list<array{name: ?string, style: int}>
     */
    private function readExtendedSheet(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return [];
        }

        $shared = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $root = simplexml_load_string($sharedXml);
            foreach ($root->si as $si) {
                $text = '';
                foreach ($si->xpath('.//*[local-name()="t"]') as $node) {
                    $text .= (string) $node;
                }
                $shared[] = $text;
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet2.xml') ?: $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            return [];
        }

        $sheet = simplexml_load_string($sheetXml);
        $rows = [];

        foreach ($sheet->sheetData->row as $row) {
            $rowIndex = (int) $row['r'];
            if ($rowIndex < 2) {
                continue;
            }

            $name = null;
            $style = 0;
            foreach ($row->c as $cell) {
                $ref = (string) $cell['r'];
                if (! str_starts_with($ref, 'A')) {
                    continue;
                }
                $style = (int) $cell['s'];
                $value = isset($cell->v) ? (string) $cell->v : null;
                if ((string) $cell['t'] === 's' && $value !== null) {
                    $name = $shared[(int) $value] ?? null;
                } else {
                    $name = $value;
                }
            }

            $rows[] = ['name' => $name, 'style' => $style];
        }

        return $rows;
    }
}
