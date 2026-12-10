# Financial Years and Fiscal Periods — Database Design

**System:** PFD Enorsia UK Ltd. Accounting System
**Module:** Accounting (foundation)
**Status:** Proposed database design (revised)
**Related tables:** `acc_vouchers`, `acc_voucher_sequences`, `acc_journals` (see `voucher_database_design.md` and `journal_database_design.md`). Office handling: see `office_design.md`

---

## 1. Purpose

Two small tables define the company's accounting calendar:

| Table | Holds | Answers the question |
|---|---|---|
| `acc_financial_years` | One row per financial year | "Which year does this transaction belong to?" |
| `acc_fiscal_periods` | Twelve monthly rows per financial year | "Is this month still open for posting?" |

They are used by vouchers (numbering and date validation), journals (reporting period), period closing and financial reports.

The calendar is **company-wide**. UK and BD are offices inside one company, so there is one calendar and one close: closing a period or year closes it for both offices.

## 2. Company calendar

| Setting | Value |
|---|---|
| Financial year | October to September |
| Start | 1 October |
| End | 30 September of the following year |
| Length | Exactly 12 months |
| Accounting periods | 12 monthly periods |

### Example: FY 2026–2027

| Period no. | Month | Start date | End date |
|---:|---|---|---|
| 1 | October 2026 | 2026-10-01 | 2026-10-31 |
| 2 | November 2026 | 2026-11-01 | 2026-11-30 |
| 3 | December 2026 | 2026-12-01 | 2026-12-31 |
| 4 | January 2027 | 2027-01-01 | 2027-01-31 |
| 5 | February 2027 | 2027-02-01 | 2027-02-28 |
| 6 | March 2027 | 2027-03-01 | 2027-03-31 |
| 7 | April 2027 | 2027-04-01 | 2027-04-30 |
| 8 | May 2027 | 2027-05-01 | 2027-05-31 |
| 9 | June 2027 | 2027-06-01 | 2027-06-30 |
| 10 | July 2027 | 2027-07-01 | 2027-07-31 |
| 11 | August 2027 | 2027-08-01 | 2027-08-31 |
| 12 | September 2027 | 2027-09-01 | 2027-09-30 |

---

## 3. Table: `acc_financial_years`

| Column | Suggested data type | Example | Purpose |
|---|---|---|---|
| `id` | BIGINT UNSIGNED, PK | `1` | Primary key |
| `name` | VARCHAR(30), UNIQUE | `FY 2026–2027` | Display name in screens and reports |
| `year_label` | VARCHAR(10), UNIQUE | `2026` | Short label used inside voucher numbers (`BPV-2026-0001`). See decision in section 8 |
| `start_date` | DATE | `2026-10-01` | First day of the financial year |
| `end_date` | DATE | `2027-09-30` | Last day of the financial year |
| `status` | VARCHAR(10) | `open` | `open` or `closed` |
| `closed_by` | BIGINT UNSIGNED, FK, NULL | `8` | User who closed the year |
| `closed_at` | TIMESTAMP, NULL | | When the year was closed |
| `created_at` | TIMESTAMP, NULL | | Record creation time |
| `updated_at` | TIMESTAMP, NULL | | Last update time |

There is no `closing_journal_id` column. The year-end close creates **one closing journal per office** (section 7), so the closing journals are found through `acc_journals` by `financial_year_id` and `source_type = 'year_end_close'`, not through a single column here.

### Recommended SQL

```sql
CREATE TABLE acc_financial_years (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(30) NOT NULL,
    year_label VARCHAR(10) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'open',
    closed_by BIGINT UNSIGNED NULL,
    closed_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    CONSTRAINT uq_acc_financial_years_name UNIQUE (name),
    CONSTRAINT uq_acc_financial_years_label UNIQUE (year_label),
    CONSTRAINT chk_acc_financial_years_dates CHECK (end_date > start_date),
    CONSTRAINT chk_acc_financial_years_status CHECK (status IN ('open', 'closed'))
);
```

### Column explanations

**`name`:** Human-readable, for example `FY 2026–2027`. It is only for display.

**`year_label`:** The short value placed in voucher numbers and used by `acc_voucher_sequences`. Keep it stable once vouchers exist for the year.

**`start_date` / `end_date`:** The exact range. Every voucher date must fall inside the range of its financial year.

**`status`:** `open` while the year is in use. `closed` after the year-end close; a closed year accepts no posting.

### Example records

| id | name | year_label | start_date | end_date | status |
|---:|---|---|---|---|---|
| 1 | FY 2025–2026 | 2025 | 2025-10-01 | 2026-09-30 | closed |
| 2 | FY 2026–2027 | 2026 | 2026-10-01 | 2027-09-30 | open |

---

## 4. Table: `acc_fiscal_periods`

| Column | Suggested data type | Example | Purpose |
|---|---|---|---|
| `id` | BIGINT UNSIGNED, PK | `15` | Primary key |
| `financial_year_id` | BIGINT UNSIGNED, FK | `2` | References `acc_financial_years.id` |
| `period_number` | TINYINT UNSIGNED | `3` | Order inside the year: 1 = October … 12 = September |
| `name` | VARCHAR(30) | `December 2026` | Display name |
| `start_date` | DATE | `2026-12-01` | First day of the period |
| `end_date` | DATE | `2026-12-31` | Last day of the period |
| `status` | VARCHAR(10) | `open` | `open`, `closed` or `locked` |
| `closed_by` | BIGINT UNSIGNED, FK, NULL | `8` | User who closed the period |
| `closed_at` | TIMESTAMP, NULL | | When it was closed |
| `created_at` | TIMESTAMP, NULL | | Record creation time |
| `updated_at` | TIMESTAMP, NULL | | Last update time |

### Recommended SQL

```sql
CREATE TABLE acc_fiscal_periods (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    financial_year_id BIGINT UNSIGNED NOT NULL,
    period_number TINYINT UNSIGNED NOT NULL,
    name VARCHAR(30) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'open',
    closed_by BIGINT UNSIGNED NULL,
    closed_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    CONSTRAINT uq_acc_fiscal_periods_number UNIQUE (financial_year_id, period_number),
    CONSTRAINT fk_acc_fiscal_periods_year
        FOREIGN KEY (financial_year_id) REFERENCES acc_financial_years(id)
        ON DELETE RESTRICT,
    CONSTRAINT chk_acc_fiscal_periods_dates CHECK (end_date >= start_date),
    CONSTRAINT chk_acc_fiscal_periods_status CHECK (status IN ('open', 'closed', 'locked')),

    INDEX idx_acc_fiscal_periods_dates (start_date, end_date)
);
```

### Column explanations

**`financial_year_id`:** The year the period belongs to. Deleting a year that has periods is blocked.

**`period_number`:** 1 to 12 counted from the start of the year (October = 1). Use it for sorting and for "year to date" reports, never the calendar month number.

**`start_date` / `end_date`:** The exact month range. A voucher date finds its period by `date BETWEEN start_date AND end_date`.

**`status`:**

| Status | Meaning | Posting allowed? |
|---|---|---|
| `open` | Normal working period | Yes |
| `closed` | Month-end done; finished | No. Reopening needs permission and an audit record |
| `locked` | Permanently final, for example after the accounts are filed | No. Cannot be reopened in the application |

### Example records for FY 2026–2027

| id | financial_year_id | period_number | name | start_date | end_date | status |
|---:|---:|---:|---|---|---|---|
| 13 | 2 | 1 | October 2026 | 2026-10-01 | 2026-10-31 | closed |
| 14 | 2 | 2 | November 2026 | 2026-11-01 | 2026-11-30 | closed |
| 15 | 2 | 3 | December 2026 | 2026-12-01 | 2026-12-31 | open |
| 16 | 2 | 4 | January 2027 | 2027-01-01 | 2027-01-31 | open |
| 17 | 2 | 5 | February 2027 | 2027-02-01 | 2027-02-28 | open |
| 18 | 2 | 6 | March 2027 | 2027-03-01 | 2027-03-31 | open |
| 19 | 2 | 7 | April 2027 | 2027-04-01 | 2027-04-30 | open |
| 20 | 2 | 8 | May 2027 | 2027-05-01 | 2027-05-31 | open |
| 21 | 2 | 9 | June 2027 | 2027-06-01 | 2027-06-30 | open |
| 22 | 2 | 10 | July 2027 | 2027-07-01 | 2027-07-31 | open |
| 23 | 2 | 11 | August 2027 | 2027-08-01 | 2027-08-31 | open |
| 24 | 2 | 12 | September 2027 | 2027-09-01 | 2027-09-30 | open |

---

## 5. Data flow: how vouchers and journals use these tables

```text
 User enters voucher date 2026-12-08
          |
          v
 find period:  date BETWEEN start_date AND end_date  -> December 2026 (id 15)
 find year:    period.financial_year_id              -> FY 2026–2027 (id 2)
          |
          v
 acc_vouchers: financial_year_id = 2, fiscal_period_id = 15
          |
   at POSTING, inside the transaction:
     - period.status must be 'open' and year.status 'open'
     - sequence row = (office_id, financial_year_id = 2, voucher type)
     - number = prefix + year_label + sequence -> BPV-2026-0001
          |
          v
 acc_journals: copies office_id, financial_year_id and fiscal_period_id
          |
          v
 Reports filter by period or year (and by office when needed)
```

### Where each table is referenced

| Table | Column | Uses |
|---|---|---|
| `acc_vouchers` | `financial_year_id`, `fiscal_period_id` | Date validation and numbering |
| `acc_voucher_sequences` | `financial_year_id` (with `office_id`) | One sequence per office, type and year |
| `acc_journals` | `financial_year_id`, `fiscal_period_id` | Reporting period |
| Reports | `acc_fiscal_periods.start_date/end_date` | Monthly and year-to-date reports |

---

## 6. Creating a year and its periods

The 12 periods are created automatically when a financial year is created.

```text
createFinancialYear(start_date = 2026-10-01)
  end_date   = start_date + 1 year - 1 day              -> 2027-09-30
  name       = "FY 2026–2027"
  year_label = per company rule (section 8)
  for n in 1..12:
      period start = start_date + (n-1) months
      period end   = last day of that month
      name         = month name + year
      status       = open
  all in one database transaction
```

**Historical data (the last four years):**

1. Create the four historical financial years and their periods.
2. Enter vouchers year by year, in date order (UK vouchers, and BD cost vouchers with the BD office).
3. Close each historical year after entry and balance-checking (the Trial Balance must balance).
4. Mark old years `locked` once management has agreed they are final.

---

## 7. Closing

Closing is company-wide: one close covers both offices.

### Monthly close

1. Check that no draft, submitted or approved vouchers remain in the period, **for any office** (post or cancel them). This includes the BD month-end cost voucher, which is entered by the UK team after the BD cost list arrives. Do not close the month before it is posted.
2. Check that the Trial Balance for the period balances. It balances overall and for each office, because every voucher and journal belongs to exactly one office.
3. Set the period to `closed`, recording `closed_by` and `closed_at`.
4. No journal is created.

A period may only be closed when all earlier periods of the year are already closed.

### Year-end close

1. Close periods 1 to 11. Post any year-end adjustments (accruals, prepayments, depreciation) as Journal Adjustment vouchers in period 12.
2. With period 12 still open, post **one closing journal per office** that has posted lines in the year (`source_type = 'year_end_close'`, dated 30 September). Each journal has that office's `office_id`, and moves that office's net profit or loss from its income and expense accounts into Retained Earnings.
3. Close period 12.
4. Set the year `closed`, recording `closed_by` and `closed_at`.
5. Opening balances of the next year are then the closing balances of balance sheet accounts. Income and expense accounts start at zero.

**Why one closing journal per office:**

- Every journal has one `office_id`, so a single company-wide closing journal does not fit.
- Office-restricted accounts (for example a BD-only expense account, see `acc_accounts.office_id`) can only be used by journals of that office. A BD closing journal can close them; a UK one cannot.
- Per-office reports stay correct after the close.

**Retained Earnings must have `office_id = NULL`** (both offices), because each office's closing journal posts to it.

Profit & Loss for a year must exclude the closing journals (filter by `source_type`), otherwise the profit shows as zero.

### Reopening

| Action | Rule |
|---|---|
| Reopen a `closed` period | Needs a specific permission and an audit record. Not allowed if the year is closed or the period is `locked` |
| Reopen a closed year | Needs a special permission; the year-end closing journals (all offices) must first be reversed |
| `locked` | Cannot be reopened in the application |

---

## 8. Business rules and validation

1. A financial year spans exactly 12 months, and `end_date` is the day before the next year's `start_date`.
2. Financial years must not overlap, and there must be no gaps between consecutive years.
3. Each year has exactly 12 periods, numbered 1 to 12, with no gaps or overlaps. Together they cover the year's date range exactly.
4. A voucher's `voucher_date` must fall inside the date range of its period.
5. Posting is allowed only when both the period and the year are `open`.
6. A closed year cannot contain an open period.
7. A year can be closed only when all 12 periods are closed, the Trial Balance balances, and a closing journal exists for every office that has posted lines in the year.
8. A financial year or period with vouchers or journals must never be deleted.
9. `year_label` is not changed once vouchers have been numbered in that year.
10. Opening and closing balances come from journals only. No balance column is stored on these tables.
11. At most one `year_end_close` journal per office and financial year. A repeat is rejected by a service check (and is also blocked once the year is `closed`).
12. The calendar has no office column. Closing a period or year always applies to all offices.

### Decision: year label in voucher numbers

The financial year is labelled FY 2026–2027, but voucher numbers use a single year, for example `BPV-2026-0001`. Two options:

| Option | `year_label` | Voucher number in Dec 2026 |
|---|---|---|
| Start year (assumed in these examples) | `2026` | `BPV-2026-0001` |
| End year | `2027` | `BPV-2027-0001` |

The examples in all design documents use `2026`, which matches the start-year option. Confirm with management, because it must not change after numbers are issued. A fuller label (`2026-27`) is also possible if the VARCHAR(10) column holds it, but the voucher number then becomes longer. The separate decision on adding the office code to voucher numbers is in `office_design.md`.

## 9. Fields deliberately excluded

| Field | Where it belongs | Reason |
|---|---|---|
| Opening / closing balances | Calculated from journals | Avoid a second source of truth |
| Exchange rates | `acc_exchange_rates` (to be designed) | A separate monthly rate table |
| Office | Not on these tables | One company calendar shared by all offices; offices differ by `office_id` on vouchers and journals |
| Per-office period status | Not needed | One company-wide close |
| Closing journal reference | `acc_journals` | One closing journal per office, found by year and `source_type` |

## 10. Relationships

```text
acc_financial_years 1 ---- 12 acc_fiscal_periods
        |  1                        |  1
        |  many                     |  many
 acc_vouchers  <-------------------+
        |
        v
 acc_journals (copies office, year and period)
   year-end close: one 'year_end_close' journal per office and year

acc_voucher_sequences (office_id, financial_year_id, voucher type)
```

## 11. Final table list

| No. | Table | Purpose |
|---:|---|---|
| 1 | `acc_financial_years` | Financial years (October to September) |
| 2 | `acc_fiscal_periods` | Twelve monthly periods per year and their open/closed status |

**Total: 2 foundation tables.** The accounting core is 11 tables: `acc_accounts`, 5 voucher tables, 2 journal tables, these 2 calendar tables and `acc_offices`. `acc_exchange_rates` is still to be designed.
