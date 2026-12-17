# Reporting Design (GL, Trial Balance, P&L, Balance Sheet, Cash Flow, Year-End Close)

Project: PFD Enorsia UK Ltd accounting software (Laravel)
Depends on: office_design, acc_accounts_schema, financial_year_period_design, voucher_database_design, journal_database_design, exchange_rate_design

---

## 0. Read this first

### 0.1 Core rule

```
Voucher (editable entry)  --post-->  Journal + Journal Lines (immutable ledger)  --read-->  Reports
```

- Reports are **queries only**. They create and store nothing (except the year-end closing journals, section 8).
- Reports read **only `acc_journal_lines`** (joined to `acc_journals` and `acc_accounts`).
- Reports use the **stored GBP amounts**. They never read `acc_exchange_rates` and never recalculate from a rate.
- Vouchers are never read by reports, except to build a link back to the voucher for drill-down.

### 0.2 Column names used in this document (ASSUMPTION)

I wrote this without your migration files open. The table names are from your design. The column names below are what I assumed. **Rename them to match your migrations.**

| Table | Columns used here |
|---|---|
| `acc_accounts` | `id`, `code`, `name`, `type` (asset, liability, equity, income, expense), `parent_id`, `is_group`, `office_id` (nullable), `cash_flow_category` (nullable, see 7.3) |
| `acc_journals` | `id`, `office_id`, `journal_number`, `journal_date`, `fiscal_period_id`, `source_type`, `source_id`, `description` |
| `acc_journal_lines` | `id`, `journal_id`, `office_id`, `account_id`, `debit`, `credit` (both GBP), `original_currency`, `original_debit`, `original_credit`, `line_description` |
| `acc_financial_years` | `id`, `label`, `start_date`, `end_date`, `status` |
| `acc_fiscal_periods` | `id`, `financial_year_id`, `start_date`, `end_date`, `status` |

If `acc_journal_lines` stores one signed `amount` instead of `debit`/`credit`, adjust the SQL in section 2.

### 0.3 Sign convention

| Account type | Normal balance | Balance formula |
|---|---|---|
| Asset, Expense | Debit | `SUM(debit) - SUM(credit)` |
| Liability, Equity, Income | Credit | `SUM(credit) - SUM(debit)` |

One helper computes `net = debit - credit` everywhere. Only the **display** flips the sign for credit-normal accounts.

---

## 1. Shared building block: `LedgerBalanceQuery`

All reports use one query service. This is the main "minimal code" decision: write the SQL once.

### 1.1 What it does

```php
LedgerBalanceQuery::forPeriod(
    ?int   $officeId,        // null = consolidated
    Carbon $from,
    Carbon $to,
    array  $accountIds = [], // empty = all
    array  $excludeSourceTypes = [],  // e.g. ['year_end_close']
    array  $onlySourceTypes = []
)
```

It returns one row per account:

| account_id | opening_net | period_debit | period_credit | closing_net |
|---|---|---|---|---|

### 1.2 SQL core

```sql
SELECT
    l.account_id,
    SUM(CASE WHEN j.journal_date <  :from THEN l.debit - l.credit ELSE 0 END) AS opening_net,
    SUM(CASE WHEN j.journal_date BETWEEN :from AND :to THEN l.debit  ELSE 0 END) AS period_debit,
    SUM(CASE WHEN j.journal_date BETWEEN :from AND :to THEN l.credit ELSE 0 END) AS period_credit
FROM acc_journal_lines l
JOIN acc_journals j ON j.id = l.journal_id
WHERE j.journal_date <= :to
  AND (:office IS NULL OR l.office_id = :office)
  AND (/* excluded source types, see below */)
GROUP BY l.account_id;
```

`closing_net = opening_net + period_debit - period_credit`.

### 1.3 Why opening balance works with no special code

Income and expense accounts are zeroed by the year-end closing journals. So "all lines before the start date" is automatically zero for income and expense accounts in a new year, and the full carried balance for asset, liability and equity accounts. No "opening balance" table is needed for reports.

### 1.4 Include or exclude closing journals

| Report | Closing journals (`source_type = 'year_end_close'`) |
|---|---|
| General Ledger | Include (they are real entries) |
| Trial Balance | Include |
| Profit & Loss | **Exclude** |
| Balance Sheet | Include |

Important: for the P&L the opening-balance part is not used (P&L is a period flow), so only the period lines need the exclusion.

---

## 2. General Ledger

### 2.1 What it is

Every posted line for chosen accounts in a date range, in order, with an opening balance and a running balance.

### 2.2 Filters

| Filter | Source | Default |
|---|---|---|
| Office | `acc_offices` + "All offices" | All |
| Account (one or many) | `acc_accounts` (posting accounts only) | Required |
| From / To date | date picker, or pick a fiscal period | Current fiscal period |
| Voucher type | `acc_voucher_types` | All |
| Currency of original voucher | GBP / BDT | All |

Quick picks: "This period", "This financial year", "Last financial year".

### 2.3 Query

```sql
SELECT j.journal_date, j.journal_number, j.source_type, j.source_id,
       COALESCE(l.line_description, j.description) AS description,
       l.debit, l.credit,
       l.original_currency, l.original_debit, l.original_credit,
       j.office_id
FROM acc_journal_lines l
JOIN acc_journals j ON j.id = l.journal_id
WHERE l.account_id = :account
  AND j.journal_date BETWEEN :from AND :to
  AND (:office IS NULL OR l.office_id = :office)
ORDER BY j.journal_date, j.id, l.id;
```

Opening balance (separate small query):

```sql
SELECT COALESCE(SUM(l.debit - l.credit), 0)
FROM acc_journal_lines l
JOIN acc_journals j ON j.id = l.journal_id
WHERE l.account_id = :account AND j.journal_date < :from
  AND (:office IS NULL OR l.office_id = :office);
```

Running balance: compute in PHP while looping the rows (`$running += debit - credit`). That is simple and avoids window-function differences. With pagination, carry the running balance from the previous page by computing the sum of earlier rows, or use `SUM() OVER (ORDER BY ...)` if you page.

### 2.4 Example output (Lloyds Revenue, 1 Jan to 31 Jan 2027)

| Date | Journal | Description | Debit | Credit | Balance |
|---|---|---|---|---|---|
| | | **Opening balance** | | | 10,000.00 Dr |
| 03 Jan | JRV-2027-0004 | Worldpay settlement | 2,500.00 | | 12,500.00 Dr |
| 10 Jan | JIV-2027-0011 | Transfer to Lloyds Expense | | 3,000.00 | 9,500.00 Dr |
| | | **Totals / Closing balance** | 2,500.00 | 3,000.00 | **9,500.00 Dr** |

### 2.5 View (user-friendly)

- **Top bar:** filters in one row (office, account search-select, date range, voucher type) and an **Apply** button. Keep filters in the URL query string so the page can be bookmarked and shared.
- **Account search-select:** type code or name (`100-001` or "Lloyds"). Show code + name + office badge.
- **Table:**
  - Opening balance row first (grey background), totals row last (bold).
  - Debit and credit right-aligned with thousands separators and 2 decimals. Show empty cells, not `0.00`.
  - Balance shows the **Dr / Cr suffix** instead of negative numbers.
  - Journal number is a **link**: click opens the source voucher (via `source_type` + `source_id`).
  - For BDT-origin lines, show a small muted line under the amount: `BDT 125,000 @ 0.0065`.
  - Office shown as a small badge (UK / BD) only when "All offices" is chosen.
- **Footer actions:** Export CSV, Export PDF, Print.
- **Large ranges:** paginate 100 rows per page; totals and closing balance always cover the full range, not just the page.
- **Empty state:** "No posted entries for this account in this period" plus the opening balance still shown.

---

## 3. Trial Balance

### 3.1 What it is

One row per account showing its balance at a date. Total debits must equal total credits. It is the quick health check of the whole ledger.

### 3.2 Filters

Office (or consolidated), "As at" date (default: end of current period), option "Include zero balances" (default off), option "Show groups" (tree view, default on).

### 3.3 Query

Use `LedgerBalanceQuery` with `from = start of time` (or just the financial year start to show movement columns) and `to = as-at date`. For a simple TB you only need the closing net per account:

```sql
SELECT l.account_id, SUM(l.debit - l.credit) AS net
FROM acc_journal_lines l
JOIN acc_journals j ON j.id = l.journal_id
WHERE j.journal_date <= :asAt
  AND (:office IS NULL OR l.office_id = :office)
GROUP BY l.account_id
HAVING net <> 0;
```

Put `net > 0` in the Debit column and `net < 0` in the Credit column (as a positive number).

Group rows (`is_group = 1`): sum their children in PHP by walking `parent_id`. Do not post to groups; they are display-only.

### 3.4 Example (UK office, as at 31 Jan 2027)

| Code | Account | Debit | Credit |
|---|---|---|---|
| 100-001 | Lloyds Revenue | 9,500.00 | |
| 100-002 | Lloyds Expense | 3,000.00 | |
| 500-010 | PKCL Payable | | 4,200.00 |
| 300-001 | Retained Earnings | | 6,000.00 |
| 400-001 | Sales | | 2,300.00 |
| 600-001 | Rent | 0.00 hidden | |
| **Total** | | **12,500.00** | **12,500.00** |

### 3.5 The balance check (this is your test harness)

```
total_debit == total_credit   // per office AND consolidated
```

- Per office it must balance because **every journal balances on its own** (each journal has one office).
- If it does not balance, the bug is in **posting**, not the report. Show a red banner: "Trial balance is out by 0.01. Check journals posted for this office."
- Always compare in integer minor units (pence) or `bcmath`, not floats, to avoid false 0.01 differences.

### 3.5.1 Quick finder when it does not balance

```sql
SELECT j.id, j.journal_number, SUM(l.debit) AS d, SUM(l.credit) AS c
FROM acc_journals j JOIN acc_journal_lines l ON l.journal_id = j.id
GROUP BY j.id, j.journal_number
HAVING SUM(l.debit) <> SUM(l.credit);
```

Run this as an admin "Ledger integrity check" button. It lists the broken journals immediately.

### 3.6 View

- Tree table: groups collapsible, indent by level (your 4-level codes map directly to indentation).
- Debit and credit columns only; no negative numbers.
- Sticky header and a sticky totals row at the bottom.
- Green tick next to the totals when balanced, red warning with the difference when not.
- Click any account row to open the **General Ledger** pre-filled with that account, the same office and the same date range. This drill-down is the main user-friendly feature.
- Toggle: "Show movement" adds Opening / Period Debit / Period Credit / Closing columns (uses the full `LedgerBalanceQuery` output).

---

## 4. Profit & Loss

### 4.1 What it is

Income minus expenses over a period. Shows how much was earned or lost.

### 4.2 Filters

Office or consolidated, From / To (default: financial year start to today), optional comparison with the previous period or previous year.

### 4.3 Query

```sql
SELECT l.account_id, SUM(l.credit - l.debit) AS amount   -- income positive
FROM acc_journal_lines l
JOIN acc_journals j ON j.id = l.journal_id
JOIN acc_accounts a ON a.id = l.account_id
WHERE a.type IN ('income','expense')
  AND j.journal_date BETWEEN :from AND :to
  AND j.source_type <> 'year_end_close'          -- always exclude closing journals
  AND (:office IS NULL OR l.office_id = :office)
GROUP BY l.account_id;
```

Expenses come out negative with this formula; flip them for display (`expense = debit - credit`).

```
Net profit = total income - total expenses
```

### 4.4 Example (Oct 2026 to Jan 2027, consolidated, GBP)

| Account | Amount |
|---|---|
| **Income** | |
| Sales | 120,000.00 |
| **Total income** | **120,000.00** |
| **Expenses** | |
| Cost of goods | 70,000.00 |
| Rent | 8,000.00 |
| BD office costs (via PKCL) | 12,500.00 |
| **Total expenses** | **90,500.00** |
| **Net profit** | **29,500.00** |

### 4.5 UK and BD handling

- Consolidated view: one set of totals; optional column split "UK | BD | Total" (use `GROUP BY office_id` and pivot in PHP). This is very useful because BD has only expenses.
- BD amounts are already in GBP in the stored lines. Do not convert again.

### 4.6 View

- Two clear sections (Income, then Expenses), then a big **Net profit / Net loss** line (green or red).
- Account groups expandable; click an account to open the General Ledger for that account and period.
- Optional comparison columns: `This period | Previous period | Change | %`.
- Show the exact period and the note "Year-end closing entries excluded" under the title so users understand why numbers match a mid-year view.

---

## 5. Balance Sheet

### 5.1 What it is

A snapshot at one date: what the company owns (assets), what it owes (liabilities), and the owners' stake (equity).

```
Assets = Liabilities + Equity + Current-year profit (until the year is closed)
```

### 5.2 Filters

As-at date (default: today or period end). Consolidated by default, because BD has no money accounts. Office filter allowed, but show a hint that a single-office balance sheet can look incomplete.

### 5.3 Query

Same as the Trial Balance (all journals up to the as-at date, **closing journals included**), restricted to `type IN ('asset','liability','equity')`.

Then add **current-year profit** as one extra equity line:

```
current_year_profit = P&L net profit from financial_year.start_date to :asAt
                      (excluding year_end_close journals)
```

Reuse the P&L service. Do not write the profit logic twice.

Once a year is closed, its profit is already in Retained Earnings through the closing journal, so the "current-year profit" for the next year starts at zero and nothing is double counted. Compute current-year profit only for the **open** financial year that contains the as-at date. If the as-at date is in an already closed year, the closing journal is already included, so add **no** extra profit line.

### 5.4 Example (consolidated, 31 Jan 2027)

| | Amount |
|---|---|
| **Assets** | |
| Lloyds Revenue | 9,500.00 |
| Lloyds Expense | 3,000.00 |
| PKCL Loan Receivable | 2,000.00 |
| Fixed assets (net) | 15,000.00 |
| **Total assets** | **29,500.00** |
| **Liabilities** | |
| PKCL Payable | 4,200.00 |
| VAT payable | 1,800.00 |
| **Total liabilities** | **6,000.00** |
| **Equity** | |
| Share capital | 5,000.00 |
| Retained earnings | 6,000.00 |
| Current-year profit | 12,500.00 |
| **Total equity** | **23,500.00** |
| **Total liabilities + equity** | **29,500.00** |

### 5.5 Check

```
assert total_assets == total_liabilities + total_equity (including current-year profit)
```

Show a green tick when equal, a red banner with the difference otherwise. If this fails while the Trial Balance balances, the bug is in the current-year profit calculation or in the type mapping of an account (e.g. an account typed as income but placed under assets).

### 5.6 View

- Two-column layout on desktop: Assets on the left, Liabilities and Equity on the right. Single column on mobile.
- Current-year profit shown in italics with a small info icon: "Will move to Retained Earnings when the year is closed."
- Click any account to open the General Ledger as at that date.
- Show the check result at the bottom.

---

## 6. Common view and UX standards (all reports)

| Topic | Standard |
|---|---|
| Numbers | Right-aligned, thousands separator, 2 decimals, GBP symbol in the header not in every cell |
| Negative values | Parentheses or Dr/Cr suffix; never a bare minus in ledgers |
| Zero | Blank cell, not `0.00` |
| Dates | `d M Y` (e.g. 03 Jan 2027); store ISO |
| Filters | In the URL so reports are shareable and reload-safe |
| Drill-down | TB, P&L, BS row -> GL; GL row -> voucher |
| Export | CSV (raw numbers, no formatting) and PDF (formatted); same service output feeds both |
| Print | A print stylesheet; hide filters, keep header with office, period and generated date |
| Loading | Skeleton rows, not a blank page |
| Header block | Company name, report name, office, period, currency (GBP), generated by, generated at |
| Access | Permission per report (e.g. `acc.reports.ledger`, `acc.reports.trial_balance`, ...) using your existing role system |

Do not build a custom front-end framework for this: one Blade layout (`reports/_layout.blade.php`) with the header block and filter bar, and one small partial for the amount cell, is enough.

---

## 7. Cash Flow (direct method)

### 7.1 What it is

Where the real bank money came from and went to, in a period, from the two Lloyds accounts only.

### 7.2 Rules (from your business facts)

1. Look only at journals that have a line on **Lloyds Revenue** or **Lloyds Expense**.
2. Group the money by the **counter-account** (the other line of the journal).
3. **Exclude contra transfers** between the two Lloyds accounts (a journal where all bank lines are Lloyds accounts). They only move money inside the company.
4. **PKCL loans** (sent or received through BPV / BRV) are **financing**.
5. **BD costs paid by PKCL are non-cash.** They are JPV journals in the BD office with no Lloyds line, so the direct method never sees them. Show them in an optional "Non-cash items" note, not in the cash flow total.

### 7.3 Classification (small schema addition)

Add one nullable column to `acc_accounts`:

```
cash_flow_category  ENUM('operating','investing','financing') NULL
```

- Income and expense accounts default to `operating`.
- Fixed assets -> `investing`.
- PKCL loan receivable / payable, share capital -> `financing`.
- Set it in the account setup screen and seeder. This avoids hard-coding account codes in the report.

If you prefer zero schema change, map by account code ranges in a config file instead; this is simpler to start but easier to get wrong later.

### 7.4 Query

```sql
-- Step 1: journals touching a Lloyds account (excluding pure contra)
SELECT DISTINCT l.journal_id
FROM acc_journal_lines l
JOIN acc_journals j ON j.id = l.journal_id
WHERE l.account_id IN (:lloydsRevenue, :lloydsExpense)
  AND j.journal_date BETWEEN :from AND :to
  AND j.source_type <> 'year_end_close';

-- Step 2: for those journals, take the counter lines (not Lloyds)
SELECT a.cash_flow_category, l.account_id,
       SUM(l.credit - l.debit) AS cash_effect   -- credit on counter = money came in
FROM acc_journal_lines l
JOIN acc_accounts a ON a.id = l.account_id
WHERE l.journal_id IN (/* step 1 */)
  AND l.account_id NOT IN (:lloydsRevenue, :lloydsExpense)
GROUP BY a.cash_flow_category, l.account_id;
```

A pure contra journal has no non-Lloyds lines, so step 2 returns nothing for it. That is the automatic exclusion.

Check: `opening bank + net cash flow = closing bank` where bank = the two Lloyds balances from the Trial Balance. If not equal, a journal has mixed lines you have not handled (see 7.6).

### 7.5 Example (Jan 2027)

| | Amount |
|---|---|
| **Operating** | |
| Sales receipts (Worldpay / Amex) | 40,000.00 |
| Supplier payments | (22,000.00) |
| Rent | (2,000.00) |
| **Net operating** | **16,000.00** |
| **Investing** | |
| Equipment purchase | (5,000.00) |
| **Financing** | |
| PKCL loan received | 10,000.00 |
| PKCL loan repaid | (3,000.00) |
| **Net financing** | **7,000.00** |
| **Net change in cash** | **18,000.00** |
| Opening bank (both Lloyds) | 30,000.00 |
| **Closing bank (both Lloyds)** | **48,000.00** |

Non-cash note: BD costs paid by PKCL this period: 12,500.00.

### 7.6 Edge cases

- **Worldpay / Amex fee deducted before payout:** the voucher should debit bank for the net amount and debit a fees expense for the fee. Then the fee shows as an operating outflow line "Payment fees" with no extra logic. This is a voucher-entry rule, not a report rule.
- **Journal with several counter lines:** each counter line is reported separately in its own category. That works because you group by counter-account.
- **Journal with Lloyds on both sides plus another account:** rare; treat only the non-Lloyds lines and run the closing-bank check to confirm.

### 7.6.1 View

- Three blocks (Operating, Investing, Financing), each expandable to counter-accounts.
- Reconciliation strip at the bottom: Opening bank + Net change = Closing bank, with a green tick.
- Click a counter-account to open the General Ledger filtered to that account and period.
- Note line for non-cash items.

---

## 8. Year-end closing service

### 8.1 What it does

At the end of the financial year (1 Oct to 30 Sep), it zeroes every income and expense account by posting a **closing journal** and moves the profit or loss into **Retained Earnings**.

### 8.2 Design (as already agreed)

- One closing journal **per office**.
- `source_type = 'year_end_close'`, `source_id = financial_year_id`.
- Journal number `YEC-<year_label>` (office distinguishes UK and BD rows; unique on `source_type + source_id + office_id`).
- Posted to the Retained Earnings account, which must have `office_id = NULL` (shared).
- Dated on the last day of the financial year, in the last fiscal period.
- Excluded from the P&L (section 4), included everywhere else.

### 8.3 Steps

```php
public function close(FinancialYear $year): void
{
    DB::transaction(function () use ($year) {
        // 1. Preconditions
        //    - all 12 periods closed
        //    - no draft vouchers left in the year
        //    - Trial Balance balances (per office)
        //    - no existing year_end_close journal for this year

        foreach (Office::all() as $office) {
            // 2. Net balance per income/expense account for this office, this year
            $rows = LedgerBalanceQuery::forPeriod(
                $office->id, $year->start_date, $year->end_date,
                excludeSourceTypes: ['year_end_close']
            )->onlyTypes(['income', 'expense']);

            // 3. Build journal: reverse each account's balance
            //    income (credit balance) -> debit it; expense (debit balance) -> credit it
            // 4. Balancing line to Retained Earnings = profit (credit) or loss (debit)
            // 5. Save journal + lines (immutable), mark year status = closed
        }
    });
}
```

### 8.4 Example (UK office, FY 2026/27)

| Account | Debit | Credit |
|---|---|---|
| Sales (income) | 120,000.00 | |
| Cost of goods (expense) | | 70,000.00 |
| Rent (expense) | | 8,000.00 |
| Retained Earnings | | 42,000.00 |
| **Total** | **120,000.00** | **120,000.00** |

After posting, all income and expense balances for that office are zero as at 30 Sep, and Retained Earnings has increased by the profit.

### 8.5 Verification after closing (add as automatic checks)

1. Sum of income and expense balances for the closed year = 0 (per office).
2. The Trial Balance still balances.
3. The Balance Sheet at 30 Sep: Assets = Liabilities + Equity, and the "current-year profit" line is 0.
4. The Balance Sheet for 1 Oct (next year) shows the same Retained Earnings.
5. The P&L for the closed year still shows the original profit (closing journals excluded).

### 8.6 Open item

Reopening a closed year and re-closing it conflicts with the unique rule on closing journals. Decision needed before building the reopen workflow (open decision 13 in the main notes). Simplest option to propose to management: reopen deletes nothing; it posts a **reversal** of the closing journal, and a re-close posts a new one with a suffix (`YEC-2027-R1`), with the unique key including a revision number.

### 8.7 View

- A "Year-end close" wizard page with a checklist (periods closed, no drafts, TB balanced) showing green or red.
- A **preview** step: shows the closing journal lines per office before posting.
- One confirmation button, permission-restricted (`acc.year.close`).
- After closing: link to the closing journal and a banner on reports for that year: "This year is closed".

---

## 9. Laravel structure (minimal)

```
app/Services/Accounting/Reports/
    LedgerBalanceQuery.php        // shared SQL (section 1)
    GeneralLedgerReport.php
    TrialBalanceReport.php
    ProfitLossReport.php
    BalanceSheetReport.php        // reuses ProfitLossReport
    CashFlowReport.php
app/Services/Accounting/
    YearEndCloseService.php
app/Http/Controllers/Accounting/Reports/
    ReportController.php          // one controller, one method per report
resources/views/accounting/reports/
    _layout.blade.php             // header block + filter bar
    _amount.blade.php             // amount cell partial
    general-ledger.blade.php
    trial-balance.blade.php
    profit-loss.blade.php
    balance-sheet.blade.php
    cash-flow.blade.php
```

Routes (under the existing auth and permission middleware):

```
GET /accounting/reports/general-ledger
GET /accounting/reports/trial-balance
GET /accounting/reports/profit-loss
GET /accounting/reports/balance-sheet
GET /accounting/reports/cash-flow
POST /accounting/year-end/close
```

Each report class returns a plain array or DTO. The Blade view, CSV export and PDF export all consume the same array. That keeps one source of truth.

---

## 10. Build order and "done" criteria

| Step | Build | Done when |
|---|---|---|
| 1 | `LedgerBalanceQuery` + ledger integrity check | Unbalanced journal finder returns 0 rows on real data |
| 2 | General Ledger (screen + CSV) | Closing balance equals sum of lines; click-through to voucher works |
| 3 | Trial Balance | Balances for UK, for BD, and consolidated; click-through to GL works |
| 4 | Profit & Loss | Net profit matches a hand calculation for one month; closing journals excluded |
| 5 | Balance Sheet | Assets = Liabilities + Equity incl. current-year profit |
| 6 | Cash Flow | Opening bank + net change = closing bank; contra transfers excluded |
| 7 | Year-end close | After closing, income/expense = 0, TB and BS still balance |

Show step 2 and 3 to the account manager on real vouchers before continuing. Their feedback on layout is cheaper to apply now than after all five reports exist.

---

## 11. Decisions still needed (from the main open list)

- (9) Cash flow method: direct (used here).
- (11) Who may close or reopen periods and years (permission names above are placeholders).
- (13) Re-closing a year after reopening (section 8.6).
- (7) / (8) VAT and party tracking: if added later, the VAT report and supplier or customer statements become new reports on the same `LedgerBalanceQuery`; nothing here needs to change.
- New: whether to add `cash_flow_category` to `acc_accounts` (section 7.3) or use a config mapping.
