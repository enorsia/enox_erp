# EnoxSuite Expense Module: Data Model & Data Flow (lean version)

Source: `01_Expense-2026-GBP-All-Sheets_Update.xlsx` (BD + UK, reported in GBP).
Stack assumed: Laravel + MySQL (InnoDB, utf8mb4), Laravel Excel / PhpSpreadsheet already available.
Companion: `enoxsuite-expense-data-entry-flow.md` (manual entry screens and API).

## 1. Business model this assumes

- **One company** (PFD Enorsia UK Ltd) with **two offices: BD and UK**. The sheet's BANGLADESH / UNITED KINGDOM blocks are the two offices.
- **PKCL and similar companies are vendors**: normal expenses with the name in the `vendor` field.
- **An expense belongs to the office that paid it**, in the currency it was paid in. BD to UK shipping cost is booked where the bill was paid. The goods themselves are stock in Enox, not an expense here.
- More offices/countries can be added later with no code change (see section 10).

## 2. Design rules

1. **One row per payment** in `expenses`. The monthly grid from the Excel is a *report*, not stored data.
2. **Store original amount + currency + FX rate + GBP amount** on every row. Past months never change unless someone runs an explicit recalc.
3. **Categories and items live in one self-referencing table** (`parent_id`): category = parent row, line item = child row.
4. **Item `type`** (opex / capex / deposit / tax / transfer / advance) keeps P&L totals clean.
5. **`settlement`** separates money that leaves the bank from fees netted out of marketplace payouts (this reproduces the "Bank Money Out" row of the sheet).
6. FX convention matches the sheet: `units_per_gbp` (BDT per 1 GBP). `amount_gbp = original_amount / units_per_gbp`.

## 3. Tables

Three tables to start. Office, vendor and currency are plain columns, not tables.

```
expense_categories (self-referencing)  1───*  expenses
fx_rates (currency, period_month)  ── looked up when an expense is saved
```

Add `expense_attachments` later when you start uploading invoices (snippet at the end of section 4).

## 4. Migration

`database/migrations/2026_11_30_000001_create_expense_module_tables.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Category (parent row) and line item (child row) in one table.
        Schema::create('expense_categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('expense_categories');
            $t->string('office', 10);                 // BD, UK (add more later)
            $t->string('name');                       // "Courier Charges" or "Royal Mail"
            $t->unsignedSmallInteger('sort')->default(0);

            // Used on item rows (children). Ignored on category rows.
            $t->enum('type', ['opex','capex','deposit','tax','transfer','advance'])->default('opex');
            $t->enum('default_settlement', ['cash_out','netted_from_payout'])->default('cash_out');
            $t->string('default_vendor')->nullable();
            $t->boolean('is_recurring')->default(false);
            $t->decimal('recurring_amount', 14, 2)->nullable();
            $t->char('recurring_currency', 3)->nullable();
            $t->boolean('is_system_fed')->default(false); // Google/Meta ads fed from EnoxSuite
            $t->boolean('is_active')->default(true);
            $t->timestamps();

            $t->unique(['office', 'parent_id', 'name']);
        });

        Schema::create('fx_rates', function (Blueprint $t) {
            $t->id();
            $t->char('currency', 3);                  // BDT (GBP is implicit 1)
            $t->date('period_month');                 // first day of month
            $t->decimal('units_per_gbp', 14, 6);      // 166.000000 = BDT per 1 GBP
            $t->string('source', 50)->nullable();
            $t->timestamps();
            $t->unique(['currency', 'period_month']);
        });

        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained('expense_categories'); // the ITEM row
            $t->date('expense_date');
            $t->date('period_month');                 // first day of reporting month
            $t->decimal('original_amount', 14, 2);    // negative allowed (refunds/credits)
            $t->char('currency', 3);                  // BDT / GBP / ...
            $t->decimal('fx_rate', 14, 6);            // units_per_gbp used (1 for GBP)
            $t->decimal('amount_gbp', 14, 4);         // original / fx_rate, 4dp so totals reconcile
            $t->enum('settlement', ['cash_out','netted_from_payout'])->default('cash_out');
            $t->string('vendor', 150)->nullable();    // DPD, Debenhams, PKCL, Mr. Fayyaz
            $t->string('payment_method', 30)->nullable();   // bank, card, cash, bkash...
            $t->string('reference')->nullable();            // invoice / voucher / PO no.
            $t->text('notes')->nullable();
            $t->enum('source', ['manual','import','system'])->default('manual');
            $t->string('source_ref')->nullable()->unique(); // "Expenses 26-27!D87" -> idempotent import
            $t->foreignId('created_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->softDeletes();

            $t->index(['period_month', 'category_id']);
            $t->index('expense_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('fx_rates');
        Schema::dropIfExists('expense_categories');
    }
};
```

The office of an expense comes from its item row (`expense_categories.office`). Only an expense in a category of the other office would put it in the wrong office, so the form filters items by office.

Later, when you need invoice uploads:

```php
Schema::create('expense_attachments', function (Blueprint $t) {
    $t->id();
    $t->foreignId('expense_id')->constrained()->cascadeOnDelete();
    $t->string('path');
    $t->string('original_name');
    $t->unsignedInteger('size')->nullable();
    $t->timestamps();
});
```

Office defaults live in config, not a table: `config/expense.php`

```php
return [
    'offices' => [
        'BD' => ['currency' => 'BDT', 'fy_start_month' => 7],
        'UK' => ['currency' => 'GBP', 'fy_start_month' => 7],
    ],
];
```

## 5. Seed data (from the workbook)

Categories come from the two Summary tabs.
- **BD (9):** Rent, Utilities, Travel & Transport, Intl Travel & Transport, Brand Promo & Marketing, Communication, Repair & Maintenance, Misc. Expenses, Food & Refreshment.
- **UK (20):** Photoshoot, WGSN, DM - All Ads, DM - All Others, Rent Security Advance, Fee & Subscription, ASSETS, I T Equipment, Office Equipment, Mics. Equipments & Other Exps., Electricity Bill, Travel & Transport, Food Supplies, Labour Charges, Misc. Expenses, Insurance (UMBRELLA), Bank Charges, Communication Expenses, Courier Charges, Lloyds Bank (Merchant Account).

Line items are the rows under each category in `Expenses 26-27`.

Item `type` overrides (everything else is `opex`):

| Item (examples) | type |
|---|---|
| Rent Security Advance lines | deposit |
| ASSETS, I T Equipment, Office Equipment lines | capex |
| Income Tax 2024, VAT, Income Tax Expenses (BD) | tax |
| Lloyds "Amount Transferred from Business Account" | transfer |
| Mr. Nadeem Khan (Advance) Deductable | advance |

Items to seed with `default_settlement = netted_from_payout`. These come from the sheet's "Bank Money Out" formula (row 209 on 26-27, row 198 on 25-26): Amazon Ads UK/EU, Debenhams Ads, TEMU Ads, Amazon Net Exps UK/EU, Debenhams Commission / Refund Charges, TEMU, SPARTOO, KLARNA, Paypal Fee. **Confirm with finance:** the sheet also subtracts Klaviyo (row 107) in the 26-27 formula and different rows (e.g. Amex, Influencers) in column E, so the list is not consistent month to month.

`is_system_fed = true` for **Google Ads** and **Meta Ads** (already in EnoxSuite), so nobody types them twice.

## 6. Core write path (one place for FX logic)

`app/Services/ExpenseService.php`

```php
public function record(array $d): Expense
{
    $date   = Carbon::parse($d['expense_date']);
    $period = $date->copy()->startOfMonth();
    $cur    = strtoupper($d['currency']);

    $rate = $cur === 'GBP'
        ? 1.0
        : (FxRate::where('currency', $cur)->whereDate('period_month', $period)->value('units_per_gbp')
            ?? throw new DomainException("No FX rate for {$cur} {$period->format('Y-m')}. Run expense:fx-set first."));

    $item = ExpenseCategory::findOrFail($d['category_id']);

    return Expense::create([
        'category_id'     => $item->id,
        'expense_date'    => $date,
        'period_month'    => $period,
        'original_amount' => $d['original_amount'],
        'currency'        => $cur,
        'fx_rate'         => $rate,
        'amount_gbp'      => $d['original_amount'] / $rate,
        'settlement'      => $d['settlement'] ?? $item->default_settlement,
        'vendor'          => $d['vendor'] ?? $item->default_vendor,
        'payment_method'  => $d['payment_method'] ?? null,
        'reference'       => $d['reference'] ?? null,
        'notes'           => $d['notes'] ?? null,
        'source'          => $d['source'] ?? 'manual',
        'source_ref'      => $d['source_ref'] ?? null,
        'created_by'      => auth()->id(),
    ]);
}
```

The form, the importer and the recurring generator all call this one method.

## 7. Data flow

```mermaid
flowchart LR
  A[Excel tracker<br/>2 master sheets] -->|expense:import| B[Parser<br/>cell to rows]
  B --> C[ExpenseService::record]
  M[Manual form / API] --> C
  R[expense:generate-recurring] --> C
  F[(fx_rates)] --> C
  C --> D[(expenses)]
  D -->|expense:reconcile| E{Totals match<br/>Summary tabs?}
  D --> G[Reports: month x category<br/>FY, bank money out]
  S[(EnoxSuite ad spend)] --> G
  X[(Enox replica: income, POs)] --> G
  G -->|Laravel Excel + user_exports| H[Excel download]
```

### 7.1 Import (Excel to DB)

Rules the importer follows:
- **Columns C-N only** (Jul-Jun). Month comes from the column position plus the FY in the sheet name (`Expenses 26-27` means C = Jul 2026, N = Jun 2027). Columns Q-T on the 26-27 sheet (leftover Mar-Jun 2026) and the stray formula in `XEX194` on the 25-26 sheet are ignored with a warning.
- **Row types** are detected by shape:
  - BD category header: col A text ending in `:`.
  - UK category header: col A number, col B text, no month values (e.g. rows 81, 84).
  - Line item: has month values.
  - Skipped: `Totals:`, `Total:`, Grand Total rows, the conversion rate row, the "Bank Money Out" helper row, group labels like "Amazon Business Account", and the empty "PKCL Expenses" header (rows 158-163). PKCL is a vendor, not a section.
- **Matching** is by `(office block, category, normalized line-item label)`, **not** by row number, because UK rows shifted between 25-26 and 26-27.
- **Cell formulas**
  - BD `=452419/C$202` becomes `original = 452419`, `currency = BDT`.
  - `=(15542+519)/C$202` becomes `original = 16061`, `currency = BDT`. One row per cell (not one per `+` term) for history.
  - UK `=249.58+500+500+500` becomes `original = 1749.58`, `currency = GBP`.
  - Zero values and placeholders like `=((0)*167)/D$202` are skipped.
  - Only digits and `+ - * / ( ) .` are evaluated (Symfony ExpressionLanguage, `composer require symfony/expression-language`). Anything else is skipped with a warning.
- **`source_ref`** is `"<sheet>!<cell>"`, so re-running the import never duplicates rows.
- Rate row values (`C202` on 26-27, `C190` on 25-26) are loaded into `fx_rates` first.

### 7.2 Reconcile

For every category and month, compare `SUM(amount_gbp)` of imported rows against the Summary tab value (read with cached values). Report any difference above the tolerance. This is the acceptance test for the import.

### 7.3 Manual entry

Form or API calls `ExpenseService::record()`. If the month's FX rate is missing for a non-GBP currency, the save fails with a clear message instead of guessing. Details are in the data entry flow doc.

### 7.4 Recurring

`expense:generate-recurring 2026-12` creates one row per `is_recurring` item (WGSN, Claude, Klaviyo, Verisure, internet, rent...) for that month, with `source = system`, unless a row for that item and month already exists.

## 8. Example commands

```bash
# 1. Create tables and seed categories/items
php artisan migrate
php artisan db:seed --class=ExpenseSeeder

# 2. Load FX rates (BDT per 1 GBP), same numbers as the sheet's rate row
php artisan expense:fx-set BDT 2026-07 166
php artisan expense:fx-set BDT 2026-08 167
# or bulk from the rate row of the workbook
php artisan expense:fx-import storage/imports/01_Expense-2026-GBP-All-Sheets_Update.xlsx

# 3. Dry-run import (writes nothing, prints what it would do + warnings)
php artisan expense:import storage/imports/01_Expense-2026-GBP-All-Sheets_Update.xlsx --fy=2026-27 --dry-run

# 4. Real import, creating unknown items instead of failing
php artisan expense:import storage/imports/01_Expense-2026-GBP-All-Sheets_Update.xlsx --fy=2025-26 --create-missing
php artisan expense:import storage/imports/01_Expense-2026-GBP-All-Sheets_Update.xlsx --fy=2026-27 --create-missing

# 5. Verify against the workbook's Summary tabs
php artisan expense:reconcile storage/imports/01_Expense-2026-GBP-All-Sheets_Update.xlsx --fy=2026-27 --tolerance=0.05

# 6. Monthly routines
php artisan expense:generate-recurring 2026-12
php artisan expense:recalc-month BDT 2026-08     # only after correcting that month's rate

# 7. Manual record from tinker (same path the form will use)
php artisan tinker
>>> app(\App\Services\ExpenseService::class)->record([
...   'category_id'     => ExpenseCategory::where('office','BD')->where('name','Electricity bill')->value('id'),
...   'expense_date'    => '2026-07-31',
...   'original_amount' => 69930,
...   'currency'        => 'BDT',
...   'vendor'          => 'DESCO',
...   'reference'       => 'DESCO-0726',
... ]);
```

Sample output (dry run):

```
Sheet: Expenses 26-27  (FY 2026-27, Jul-26..Jun-27)
Rates found: Jul-26=166, Aug-26=167
Rows to create: 214   Skipped (zero/placeholder): 1,038
Warnings:
  - Cols Q:T contain data (Mar-Jun 2026): ignored
  - UK row 117 "Amazon Business Account": group label, skipped
  - Unknown item: UK / DM - All Others / "Anthropic Claude" (use --create-missing)
Dry run only, nothing written.
```

Sample output (reconcile):

```
FY 2026-27   categories: 29   months: 12
OK   BD / Rent / 2026-07                 2,725.42 = 2,725.42
OK   UK / DM - All Ads / 2026-08        24,317.40 = 24,317.40
DIFF UK / Courier Charges / 2026-09     3,509.99 vs 3,508.12  (diff 1.87)
Result: 347 OK, 1 difference
```

## 9. Worked examples (how one cell becomes data)

| Sheet cell | What the sheet holds | Row in `expenses` |
|---|---|---|
| `Expenses 26-27!C9` Electricity bill, Jul 26 | `=69930/C$202`, rate 166 | item = Electricity bill (BD), original 69,930 BDT, fx 166, **amount_gbp 421.2651**, cash_out |
| `Expenses 26-27!D88` Meta Ads, Aug 26 | `2318.96` (GBP) | original 2,318.96 GBP, fx 1, amount_gbp 2,318.96, cash_out (item flagged `is_system_fed`) |
| `Expenses 26-27!D122` Debenhams commission, Aug 26 | `=9041.72` | original 9,041.72 GBP, **settlement = netted_from_payout** |
| `Expenses 26-27!D6` Office building, Aug 26 | `=453226/D$202`, rate 167 | original 453,226 BDT, fx 167, amount_gbp 2,713.9341 |

## 10. Report queries

Month x category grid (opex only, GBP). `i` is the item row, `c` its category:

```sql
SELECT i.office,
       c.name AS category,
       e.period_month,
       ROUND(SUM(e.amount_gbp), 2) AS gbp
FROM expenses e
JOIN expense_categories i ON i.id = e.category_id
JOIN expense_categories c ON c.id = i.parent_id
WHERE e.deleted_at IS NULL
  AND i.type = 'opex'
  AND e.period_month BETWEEN '2026-07-01' AND '2027-06-01'
GROUP BY i.office, c.name, e.period_month
ORDER BY i.office, c.name, e.period_month;
```

Bank money out vs netted from payouts, per month:

```sql
SELECT e.period_month,
       ROUND(SUM(CASE WHEN e.settlement = 'cash_out'           THEN e.amount_gbp END), 2) AS bank_money_out,
       ROUND(SUM(CASE WHEN e.settlement = 'netted_from_payout' THEN e.amount_gbp END), 2) AS netted_in_payouts,
       ROUND(SUM(e.amount_gbp), 2) AS total
FROM expenses e
JOIN expense_categories i ON i.id = e.category_id
WHERE e.deleted_at IS NULL AND i.type = 'opex'
  AND e.period_month BETWEEN '2026-07-01' AND '2027-06-01'
GROUP BY e.period_month ORDER BY e.period_month;
```

Financial-year total per office (July start; change the interval if an office uses another year-end):

```sql
SELECT i.office,
       YEAR(DATE_SUB(e.period_month, INTERVAL 6 MONTH)) AS fy_start_year,
       ROUND(SUM(e.amount_gbp), 2) AS gbp
FROM expenses e
JOIN expense_categories i ON i.id = e.category_id
WHERE e.deleted_at IS NULL
GROUP BY i.office, fy_start_year;
```

## 11. Adding a new office or country later

1. Add it to `config/expense.php` (currency, FY start month).
2. Seed its categories and items with `office = 'AE'`.
3. Set its FX rates: `php artisan expense:fx-set AED 2027-01 4.6`.

No migration. Reports group by `office`, and amounts always roll up to GBP.

## 12. Phase 1 checklist

- [ ] Migration + `ExpenseSeeder`
- [ ] `FxRate` and `expense:fx-set` / `expense:fx-import`
- [ ] `ExpenseService::record()`
- [ ] `expense:import` (dry-run first) for 25-26 and 26-27
- [ ] `expense:reconcile` shows 0 differences (or each one explained)
- [ ] Confirm with finance: the netted-from-payout list, Klaviyo treatment

## 13. Trade-offs to be aware of

- **Office, vendor and currency are plain columns**, so there is no integrity check on spelling. Offices are validated against `config/expense.php`, and the vendor field suggests existing values to avoid typos. Splitting vendors into a table later is an easy migration if you need vendor reports.
- **Category and item share one table**, which keeps things simple, but item-only columns (`type`, `default_settlement`, recurring) are unused on category rows.
- **4-decimal `amount_gbp`** is stored so imported totals match the sheet to the penny. Round only when displaying.
- **History is imported one row per cell**, not per `+` term. Real transaction detail exists only from go-live onward.
- **Manual monthly FX** (not an API) so numbers stay consistent with your accountant's rates.
