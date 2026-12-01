<?php

namespace Database\Seeders;

use App\Models\Accounting\AccExpenseCategory;
use App\Models\Accounting\AccOffice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AccExpenseCategorySeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AccOfficeSeeder::class);

        $path = database_path('seeders/data/expense_categories.json');
        if (! is_readable($path)) {
            $this->command?->error('Missing expense_categories.json. Run documents/Accounting/build_expense_category_json.py first.');

            return;
        }

        /** @var array{BD: list<array<string, mixed>>, UK: list<array<string, mixed>>} $data */
        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        $offices = [
            'BD' => AccOffice::query()->where('code', '20000')->firstOrFail(),
            'UK' => AccOffice::query()->where('code', '30000')->firstOrFail(),
        ];

        DB::transaction(function () use ($data, $offices): void {
            foreach (['BD', 'UK'] as $officeKey) {
                $office = $offices[$officeKey];
                $codeCursor = $this->codeCursorForOffice($office);
                $this->seedNodes($data[$officeKey], $office, null, $codeCursor, 0);
            }
        });
    }

    private function codeCursorForOffice(AccOffice $office): int
    {
        $base = (int) $office->code;
        $maxUsed = AccExpenseCategory::query()
            ->where('acc_office_id', $office->id)
            ->pluck('code')
            ->map(fn (string $code) => (int) $code)
            ->filter(fn (int $value) => $value > $base)
            ->max();

        return $maxUsed ? (int) $maxUsed : $base;
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     */
    private function seedNodes(array $nodes, AccOffice $office, ?int $parentId, int &$codeCursor, int $sortBase): void
    {
        foreach ($nodes as $index => $node) {
            $sort = $sortBase + $index + 1;
            $name = (string) $node['name'];

            $payload = [
                'acc_office_id' => $office->id,
                'parent_id' => $parentId,
                'name' => $name,
                'sort' => $sort,
                'type' => (string) ($node['type'] ?? 'opex'),
                'default_settlement' => (string) ($node['default_settlement'] ?? 'cash_out'),
                'is_recurring' => (bool) ($node['is_recurring'] ?? false),
                'is_system_fed' => (bool) ($node['is_system_fed'] ?? false),
                'is_active' => true,
            ];

            $category = AccExpenseCategory::query()
                ->where('acc_office_id', $office->id)
                ->where('parent_id', $parentId)
                ->where('name', $name)
                ->first();

            if ($category) {
                $category->fill($payload);
                $category->save();
            } else {
                $codeCursor++;
                AccExpenseCategory::query()->create([
                    ...$payload,
                    'code' => (string) $codeCursor,
                ]);
                $category = AccExpenseCategory::query()
                    ->where('acc_office_id', $office->id)
                    ->where('parent_id', $parentId)
                    ->where('name', $name)
                    ->firstOrFail();
            }

            $children = $node['children'] ?? [];
            if ($children !== []) {
                $this->seedNodes($children, $office, $category->id, $codeCursor, 0);
            }
        }
    }
}