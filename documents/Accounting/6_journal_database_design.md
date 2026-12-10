# Journal Management — Database Design

**System:** PFD Enorsia UK Ltd. Accounting System
**Module:** Accounting
**Status:** Proposed database design (revised)
**Related tables:** `acc_accounts` (Chart of Accounts, see `acc_accounts_schema.md`), `acc_vouchers` and `acc_voucher_lines` (see `voucher_database_design.md`), `acc_offices` (see `office_design.md`), `acc_financial_years` and `acc_fiscal_periods` (see `financial_year_period_design.md`)

---

## 1. What is a journal?

A **journal** is the permanent, final accounting record created when a voucher is posted. It is the system's **General Ledger source**: every Trial Balance, account statement, VAT report and financial statement reads from journals.

A journal has two parts:

1. **Journal header** (`acc_journals`): one record per posted transaction.
2. **Journal lines** (`acc_journal_lines`): the debit and credit entries.

> Total Debit = Total Credit, in the transaction currency and in GBP.

Every journal belongs to exactly **one office** (`office_id`), so each journal balances on its own and the books balance per office as well as consolidated.

### Voucher vs journal

| | Voucher | Journal |
|---|---|---|
| Purpose | Business document the user creates | Final accounting record |
| Can be edited? | Yes, while draft | **Never** |
| Can be deleted? | Draft or cancelled only | **Never** |
| Has drafts, approvals, attachments? | Yes | No |
| Numbering | Number assigned at posting | Copies the voucher number |
| Read by reports? | No | **Yes, only journals** |

The voucher is how a transaction enters the system. The journal is how it is recorded forever.

> **Naming note:** "Journal Vouchers" (JIV, JRV, JPV, JAV) are a *voucher category* for transactions with no cash or bank movement. "Journals" (`acc_journals`) are the final records created from **every** posted voucher, including cash, bank, contra and journal vouchers.

## 2. Why a separate journal

1. **Audit:** the journal contains only final data that was never editable. Auditors read one set of tables with no status filters.
2. **Safe reporting:** reports cannot accidentally include drafts or rejected vouchers.
3. **Growth:** later sources (depreciation runs, EnoX sales and settlement imports, payroll, another company) can create journals through the same posting service. Vouchers remain the manual entry channel.
4. **Performance:** `acc_journal_lines` will become the largest table. Keeping it insert-only and free of workflow data makes indexing, archiving and partitioning easier.

---

## 3. Data flow

### 3.1 Posting a voucher

```text
 User creates voucher (draft)
          |
          v
  acc_vouchers + acc_voucher_lines (+ attachments)     <- editable
          |
   submit -> approve (optional workflow)
          |
          v
   POST  (one database transaction)
     1. lock the voucher row; require status draft/approved
     2. revalidate office, accounts (incl. office rule), lines,
        totals, rate, period and year
     3. lock sequence row, generate voucher number (BPV-2026-0001)
     4. INSERT acc_journals            (header copy, incl. office_id)
     5. INSERT acc_journal_lines       (line copy, incl. office_id)
     6. verify journal debit = credit
     7. UPDATE voucher: status=posted, voucher_number, journal_id
          |
          v
  acc_journals + acc_journal_lines                    <- immutable ledger
          |
          v
 Reports: Trial Balance, account statements, VAT, cash flow
 (per office or consolidated)
```

If any step fails, the whole transaction rolls back: no number is consumed, no journal exists and the voucher stays as it was.

### 3.2 Correcting a posted voucher

```text
 Posted voucher V1 -> Journal J1          (never touched)
          |
 User clicks "Reverse"
          v
 Reversal voucher V2 (reverses_voucher_id = V1, lines swapped, same office)
          |
 submit -> approve -> POST
          v
 Journal J2 (reverses_journal_id = J1, debit/credit swapped)
          |
 Net effect of J1 + J2 = 0
          |
 User posts a new, correct voucher V3 -> Journal J3
```

### 3.3 Journal sources

| `source_type` | Created by | `source_id` | Status |
|---|---|---|---|
| `voucher` | Voucher posting | Voucher ID | Now |
| `year_end_close` | Year-end close, **one journal per office** | Financial year ID | Now |
| `depreciation` | Depreciation run | Run ID | Future |
| `enox_sales` | EnoX sales/settlement import | Import ID | Future |

All sources use the same posting service, validation rules and tables. Year-end closing journals are created by the system, not through a voucher; see `financial_year_period_design.md` (section 7).

---

## 4. Database overview

| Table | Responsibility |
|---|---|
| `acc_journals` | Journal header: one immutable record per posted transaction |
| `acc_journal_lines` | Immutable debit and credit entries |

Related existing tables:

- `acc_accounts`: accounts referenced by journal lines
- `acc_vouchers`: the source document (`acc_vouchers.journal_id` points to its journal)
- `acc_offices`, `acc_financial_years`, `acc_fiscal_periods`, the users table

Journals have **no `status`, no `updated_at` and no soft delete**: a journal exists only once it is final.

---

## 5. Table: `acc_journals` — Journal Header

| Column | Suggested data type | Example | Purpose |
|---|---|---|---|
| `id` | BIGINT UNSIGNED, PK | `7001` | Primary key |
| `journal_number` | VARCHAR(40) | `BPV-2026-0001` | Official number shown in reports. For voucher-sourced journals it is the voucher number. Unique within office |
| `office_id` | BIGINT UNSIGNED, FK | `1` | References `acc_offices.id`; copied from the voucher. Every journal has exactly one office |
| `financial_year_id` | BIGINT UNSIGNED, FK | `2` | References `acc_financial_years.id` |
| `fiscal_period_id` | BIGINT UNSIGNED, FK | `15` | References `acc_fiscal_periods.id`; the period the entry belongs to |
| `journal_date` | DATE | `2026-12-08` | Accounting date (the voucher date) |
| `currency_code` | CHAR(3) | `GBP` | Transaction currency (`GBP` or `BDT`) |
| `exchange_rate_to_gbp` | DECIMAL(18,10) | `1.0000000000` | GBP per 1 unit of transaction currency, copied from the voucher |
| `source_type` | VARCHAR(30) | `voucher` | What created this journal: `voucher` or `year_end_close` now; more later |
| `source_id` | BIGINT UNSIGNED | `1001` | ID of the source record (voucher ID for `voucher`; financial year ID for `year_end_close`) |
| `narration` | TEXT, NULL | `Office rent for December` | Copied from the voucher |
| `reference_number` | VARCHAR(100), NULL | `RENT-DEC-2026` | Copied external reference |
| `reverses_journal_id` | BIGINT UNSIGNED, FK, NULL | `7001` | Set on a reversal journal; references the journal it cancels |
| `posted_by` | BIGINT UNSIGNED, FK | `8` | User who posted it |
| `posted_at` | TIMESTAMP | `2026-12-08 10:30:00` | Exact posting time (stored in UTC) |
| `created_at` | TIMESTAMP, NULL | | Row creation time (equals posting time) |

### Recommended SQL

```sql
CREATE TABLE acc_journals (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    journal_number VARCHAR(40) NOT NULL,
    office_id BIGINT UNSIGNED NOT NULL,
    financial_year_id BIGINT UNSIGNED NOT NULL,
    fiscal_period_id BIGINT UNSIGNED NOT NULL,
    journal_date DATE NOT NULL,
    currency_code CHAR(3) NOT NULL,
    exchange_rate_to_gbp DECIMAL(18,10) NOT NULL,
    source_type VARCHAR(30) NOT NULL,
    source_id BIGINT UNSIGNED NOT NULL,
    narration TEXT NULL,
    reference_number VARCHAR(100) NULL,
    reverses_journal_id BIGINT UNSIGNED NULL,
    posted_by BIGINT UNSIGNED NOT NULL,
    posted_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP NULL,

    CONSTRAINT uq_acc_journals_number UNIQUE (office_id, journal_number),
    CONSTRAINT uq_acc_journals_source UNIQUE (source_type, source_id, office_id),
    CONSTRAINT uq_acc_journals_reverses UNIQUE (reverses_journal_id),
    CONSTRAINT fk_acc_journals_reverses
        FOREIGN KEY (reverses_journal_id) REFERENCES acc_journals(id)
        ON DELETE RESTRICT,
    CONSTRAINT chk_acc_journals_rate CHECK (exchange_rate_to_gbp > 0),
    CONSTRAINT chk_acc_journals_currency CHECK (currency_code IN ('GBP', 'BDT')),

    INDEX idx_acc_journals_date (journal_date),
    INDEX idx_acc_journals_office_year (office_id, financial_year_id)
);
```

(Add the foreign keys to `acc_offices`, `acc_financial_years`, `acc_fiscal_periods` and the users table. Create `acc_offices` before this table.)

### Column explanations

**`journal_number`:** The voucher number copied at posting (for example `BPV-2026-0001`; if the office code is added to voucher numbers, it is copied with it). Because the voucher number is never reused, the journal number is stable and traceable. Non-voucher sources generate their own number: a year-end closing journal uses `YEC-<year_label>` (for example `YEC-2026`), which is unique per office and year; future sources use a prefix such as `DEP-2026-0001`.

**`office_id`:** The office the transaction arose in, copied from the voucher. The unique journal number is per office, so UK and BD can both have `JPV-2026-0001` unless the office code is added to the number (see `office_design.md`).

**`journal_date` and `fiscal_period_id`:** The date and period that decide which financial reports the entry appears in. Posting is only allowed when the period and the financial year are open.

**`currency_code` and `exchange_rate_to_gbp`:** Copied from the voucher so the journal is complete without the voucher. The rate is frozen here, so historical GBP reports never change. System journals such as the year-end close are posted in GBP at rate 1.

**`source_type` and `source_id`:** Link the journal back to what produced it. `(source_type, source_id, office_id)` is unique, so one source can post only once per office (this prevents double posting). For vouchers the voucher ID alone is already unique; for the year-end close, `source_id` is the financial year, so the rule gives exactly **one closing journal per office and year**. This is a polymorphic reference, so it has no foreign key; the service layer maintains it. For vouchers there is a real foreign key in the other direction: `acc_vouchers.journal_id`.

**`reverses_journal_id`:** Present only on reversal journals. Unique, so a journal can be reversed only once.

**`posted_by` / `posted_at`:** The audit trail of who made the entry final and when. Approval and submission history stays on the voucher. Timestamps are stored in UTC; there is no per-office timezone.

### Example record

| Column | Value |
|---|---|
| `id` | `7001` |
| `journal_number` | `BPV-2026-0001` |
| `office_id` | `1` (UK Office) |
| `financial_year_id` / `fiscal_period_id` | `2` / `15` (FY 2026–2027, December 2026) |
| `journal_date` | `2026-12-08` |
| `currency_code` | `GBP` |
| `exchange_rate_to_gbp` | `1.0000000000` |
| `source_type` / `source_id` | `voucher` / `1001` |
| `narration` | `Office rent for December` |
| `reference_number` | `RENT-DEC-2026` |
| `reverses_journal_id` | `NULL` |
| `posted_by` / `posted_at` | `8` / `2026-12-08 10:30:00` |

---

## 6. Table: `acc_journal_lines` — Journal Details

| Column | Suggested data type | Example | Purpose |
|---|---|---|---|
| `id` | BIGINT UNSIGNED, PK | `9001` | Primary key |
| `journal_id` | BIGINT UNSIGNED, FK | `7001` | References `acc_journals.id` |
| `line_number` | SMALLINT UNSIGNED | `1` | Order of the line within the journal |
| `account_id` | BIGINT UNSIGNED, FK | `25` | References `acc_accounts.id`; the account affected |
| `office_id` | BIGINT UNSIGNED, FK | `1` | Copied from the journal for fast reporting |
| `journal_date` | DATE | `2026-12-08` | Copied from the journal for fast reporting |
| `description` | VARCHAR(255), NULL | `December office rent` | Line-specific explanation |
| `debit_amount` | DECIMAL(20,4) | `1000.0000` | Debit in transaction currency |
| `credit_amount` | DECIMAL(20,4) | `0.0000` | Credit in transaction currency |
| `debit_base_amount` | DECIMAL(20,4) | `1000.0000` | Debit in GBP |
| `credit_base_amount` | DECIMAL(20,4) | `0.0000` | Credit in GBP |
| `created_at` | TIMESTAMP, NULL | | Row creation time |

### Recommended SQL

```sql
CREATE TABLE acc_journal_lines (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    journal_id BIGINT UNSIGNED NOT NULL,
    line_number SMALLINT UNSIGNED NOT NULL,
    account_id BIGINT UNSIGNED NOT NULL,
    office_id BIGINT UNSIGNED NOT NULL,
    journal_date DATE NOT NULL,
    description VARCHAR(255) NULL,
    debit_amount DECIMAL(20,4) NOT NULL DEFAULT 0,
    credit_amount DECIMAL(20,4) NOT NULL DEFAULT 0,
    debit_base_amount DECIMAL(20,4) NOT NULL DEFAULT 0,
    credit_base_amount DECIMAL(20,4) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL,

    CONSTRAINT uq_acc_journal_lines_line UNIQUE (journal_id, line_number),
    CONSTRAINT fk_acc_journal_lines_journal
        FOREIGN KEY (journal_id) REFERENCES acc_journals(id) ON DELETE RESTRICT,
    CONSTRAINT fk_acc_journal_lines_account
        FOREIGN KEY (account_id) REFERENCES acc_accounts(id) ON DELETE RESTRICT,
    CONSTRAINT chk_acc_journal_lines_amounts
        CHECK (debit_amount >= 0 AND credit_amount >= 0
               AND debit_base_amount >= 0 AND credit_base_amount >= 0),
    CONSTRAINT chk_acc_journal_lines_one_side
        CHECK ((debit_amount > 0) <> (credit_amount > 0)),

    INDEX idx_acc_journal_lines_account_date (account_id, journal_date),
    INDEX idx_acc_journal_lines_office_account (office_id, account_id, journal_date)
);
```

(Add the foreign key from `office_id` to `acc_offices`.)

### Column explanations

**`account_id`:** The posting account (`is_group = false`). Foreign key with `RESTRICT`, so an account that has journal lines can never be deleted. The account was allowed for the journal's office when it was posted (the account's `office_id` was `NULL` or the same office).

**`office_id` and `journal_date` (copied from the header):** The journal is immutable, so these copies can never go out of sync. They let the biggest queries (account statement, Trial Balance by date range, by office) run on this one table without a join. This is the main reason the table stays fast as it grows. Office reports filter on this column, not on the account's office.

**`debit_amount` / `credit_amount`:** Amounts in the transaction currency. Exactly one side is greater than zero.

**`debit_base_amount` / `credit_base_amount`:** The same amounts converted to GBP using the journal's rate. All consolidated reports use these columns.

**No `is_system_generated`:** That flag exists only on voucher lines. By the time the journal is created, the generated bank/contra line is simply a normal line.

### Example: Bank Payment BPV-2026-0001, rent £1,000 (journal 7001, UK)

| id | Line | Account | Debit | Credit | Debit (GBP) | Credit (GBP) |
|---:|---:|---|---:|---:|---:|---:|
| 9001 | 1 | Rent Expense | 1,000 | 0 | 1,000 | 0 |
| 9002 | 2 | Lloyds - Expense Account | 0 | 1,000 | 0 | 1,000 |
| | | **Total** | **1,000** | **1,000** | **1,000** | **1,000** |

### Example: BD month-end costs JPV-2026-0001, BDT 375,000 (journal 7002, BD)

Office BD, rate £1 = BDT 150, so `exchange_rate_to_gbp` = 0.0066666667. BD has no cash or bank account, so the credit is the amount owed for the costs (account to be confirmed).

| id | Line | Account | Debit (BDT) | Credit (BDT) | Debit (GBP) | Credit (GBP) |
|---:|---:|---|---:|---:|---:|---:|
| 9003 | 1 | Salaries Expense | 300,000 | 0 | 2,000 | 0 |
| 9004 | 2 | Rent Expense | 60,000 | 0 | 400 | 0 |
| 9005 | 3 | Utilities Expense | 15,000 | 0 | 100 | 0 |
| 9006 | 4 | Payable to PKCL - BD Costs *(to be confirmed)* | 0 | 375,000 | 0 | 2,500 |
| | | **Total** | **375,000** | **375,000** | **2,500** | **2,500** |

### Example: Amex settlement BRV-2026-0001, gross £1,000, fee £20 (journal 7003, UK)

| id | Line | Account | Debit | Credit |
|---:|---:|---|---:|---:|
| 9007 | 1 | Sales Revenue | 0 | 1,000 |
| 9008 | 2 | Payment Processing Fees | 20 | 0 |
| 9009 | 3 | Lloyds - Expense Account | 980 | 0 |
| | | **Total** | **1,000** | **1,000** |

### Example: Reversal of journal 7001 (journal 7004, UK)

Reversal voucher `BPV-2026-0002` posts journal 7004 with `reverses_journal_id = 7001`:

| id | Line | Account | Debit | Credit |
|---:|---:|---|---:|---:|
| 9010 | 1 | Lloyds - Expense Account | 1,000 | 0 |
| 9011 | 2 | Rent Expense | 0 | 1,000 |

Journals 7001 and 7004 together net to zero for both accounts. Neither is changed or deleted.

### Example: Year-end closing journal for the BD office (journal 7005, illustrative)

Created by the system on 30 September 2027, in GBP at rate 1, `source_type = 'year_end_close'`, `source_id = 2` (FY 2026–2027), `journal_number = YEC-2026`, office BD. It closes BD's expense balances (illustrative GBP amounts) into Retained Earnings:

| id | Line | Account | Debit (GBP) | Credit (GBP) |
|---:|---:|---|---:|---:|
| 9012 | 1 | Retained Earnings | 30,000 | 0 |
| 9013 | 2 | Salaries Expense | 0 | 24,000 |
| 9014 | 3 | Rent Expense | 0 | 4,800 |
| 9015 | 4 | Utilities Expense | 0 | 1,200 |

The UK office has its own closing journal (`YEC-2026` in the UK sequence of numbers). Retained Earnings must be available to both offices (`office_id = NULL`).

---

## 7. Immutability: how journals are protected

Journals are insert-only. Protect them in three layers:

1. **Database permissions:** the application's database user receives `INSERT` and `SELECT` on `acc_journals` and `acc_journal_lines`, and no `UPDATE` or `DELETE`. Migrations run with a separate administrative user.
2. **Database triggers** (a second barrier if permissions are ever misconfigured):

```sql
CREATE TRIGGER trg_acc_journals_no_update
BEFORE UPDATE ON acc_journals FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Journals are immutable';

CREATE TRIGGER trg_acc_journals_no_delete
BEFORE DELETE ON acc_journals FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Journals are immutable';
```

Create the same pair for `acc_journal_lines`.

3. **Application layer:** the Laravel models for journals have no update or delete routes or methods. Only the posting service creates journals (wrap `creating` events and throw on `updating` / `deleting`).

---

## 8. The posting service

One service creates journals. No controller or other code writes to the journal tables.

```text
PostingService::post(Voucher $voucher, User $user)

DB::transaction:
  1. $voucher = lock the voucher row (FOR UPDATE)
  2. Require: status is draft/approved, journal_id is NULL,
     office is active, voucher date inside its period,
     period and financial year both open,
     user has permission
  3. Validate lines: >= 2 lines, active posting accounts,
     every account allowed for the voucher's office
     (account office is NULL or equals voucher office),
     one side per line, debit = credit (currency and GBP),
     rate present, cash/bank rules (voucher design section 6)
  4. Lock sequence row (office + year + type), increment,
     build voucher number
  5. Insert journal header (copy fields incl. office_id,
     source_type = 'voucher')
  6. Insert journal lines (copy lines + office_id + journal_date)
  7. Re-sum the inserted lines; if debit != credit, throw (rollback)
  8. Update voucher: voucher_number, status = posted, journal_id,
     posted_by, posted_at
```

The same service later accepts other sources by taking a standard "posting request" (header data and lines) instead of a voucher. The year-end close uses it with `source_type = 'year_end_close'`, one request per office, and takes its journal number from the year label instead of a voucher sequence.

---

## 9. Reversals and corrections

1. Posted journals are never edited.
2. To correct a posted voucher, create a **reversal voucher** (see the voucher design). Posting it creates a reversal journal in the same office with `reverses_journal_id` set and debit/credit swapped.
3. A journal can be reversed only once (unique constraint), and a reversal journal cannot itself be reversed. Post a new correct voucher instead.
4. A reversal is posted in an **open period** of an open year. If the original period is closed, the reversal is dated in the current open period and states the reason in its narration.
5. The corrected entry is a new voucher with its own number and journal.
6. Year-end closing journals are not reversed from a voucher. They are reversed only as part of reopening a closed year, which needs a special permission (see `financial_year_period_design.md`).

---

## 10. Reporting from journals

Reports read only `acc_journal_lines`, joined to `acc_accounts` (and `acc_journals` when header data is needed). Add `AND l.office_id = :office_id` for a single office; leave it out for the consolidated report.

**Trial Balance (GBP):**

```sql
SELECT a.account_code, a.account_name,
       SUM(l.debit_base_amount)  AS debit_gbp,
       SUM(l.credit_base_amount) AS credit_gbp
FROM acc_journal_lines l
JOIN acc_accounts a ON a.id = l.account_id
WHERE l.journal_date BETWEEN :from AND :to
  -- AND l.office_id = :office_id      (single office)
GROUP BY a.id, a.account_code, a.account_name
ORDER BY a.account_code;
```

Every journal balances on its own and belongs to one office, so the Trial Balance balances for each office as well as consolidated.

**Account statement with running balance (debit-normal account):**

```sql
SELECT l.journal_date, j.journal_number, l.description,
       l.debit_base_amount, l.credit_base_amount,
       SUM(l.debit_base_amount - l.credit_base_amount)
           OVER (ORDER BY l.journal_date, l.journal_id, l.line_number) AS running_balance
FROM acc_journal_lines l
JOIN acc_journals j ON j.id = l.journal_id
WHERE l.account_id = :account_id
  AND l.journal_date BETWEEN :from AND :to
  -- AND l.office_id = :office_id      (single office)
ORDER BY l.journal_date, l.journal_id, l.line_number;
```

For credit-normal accounts, show the balance as `credit - debit` using the account's `normal_balance`. For the balance before the start date, sum all lines before `:from` and add it as the opening balance row.

**Profit & Loss and year-end closing journals:** a year's Profit & Loss must exclude `year_end_close` journals (join `acc_journals` and filter `source_type <> 'year_end_close'`), otherwise income and expense net to zero. Balance sheet reports include them, because they move the profit into Retained Earnings.

**Group account totals:** build the account tree from `acc_accounts.parent_id` (or its code prefix) and roll up posting-account balances in the application.

### Performance and growth

- Start with the indexes above; they cover account statements and Trial Balance.
- Amounts are `DECIMAL`, never floating point.
- When the table becomes very large (tens of millions of rows), choose from: partition `acc_journal_lines` by `journal_date` year; add a period-balance summary table (`acc_account_period_balances`) rebuilt from journals at period close; archive old closed years.
- The period-balance table is derived data and can always be rebuilt from the journals, so it never becomes a second source of truth.

---

## 11. How the tables relate

```text
acc_voucher_types
       | 1
       | many
acc_vouchers -------- 0..1 --------> acc_journals
 (journal_id)                           |
       | 1                              | 1
       | many                           | many
acc_voucher_lines                  acc_journal_lines
       | many                           | many
       | 1                              | 1
acc_accounts <-------------------------+

acc_journals 1 ---- 0..1 acc_journals (reverses_journal_id)
```

Additional relationships:

- `acc_journals.office_id` → `acc_offices.id`
- `acc_journals.financial_year_id` → `acc_financial_years.id`
- `acc_journals.fiscal_period_id` → `acc_fiscal_periods.id`
- `acc_journals.posted_by` → users table
- `acc_journal_lines.office_id` → `acc_offices.id`

---

## 12. Business rules and validation

1. A journal is created only by the posting service.
2. A journal is never updated or deleted.
3. Every journal has at least two lines.
4. Total debit equals total credit in the transaction currency and in GBP.
5. Each line has a positive debit or a positive credit, never both.
6. Each line references an account that was active and a posting account at posting time.
7. The journal's period and financial year are open at posting time.
8. `(source_type, source_id, office_id)` is unique: a source posts only once per office. For `year_end_close` this means one closing journal per office and year.
9. A journal can be reversed once; a reversal journal cannot be reversed.
10. Account type, normal balance and parent must not be changed once an account has journal lines.
11. A voucher's `journal_id` is set in the same transaction that creates the journal.
12. `journal_number` is unique within an office and is never reused.
13. Line `office_id` and `journal_date` always equal the header values (copied at insert).
14. Every journal has an active `office_id` (inherited from the voucher), and every line account was allowed for that office at posting: the account's `office_id` was `NULL` or equal to the journal's.
15. A reversal journal has the same office as the journal it reverses.

## 13. Fields deliberately excluded

| Field | Where it belongs | Reason |
|---|---|---|
| Workflow status, approvals | Voucher | A journal exists only when final |
| `updated_at`, soft delete | Nowhere | Journals are immutable |
| Attachments | Voucher | Evidence stays with the source document |
| Generated-line flag | Voucher line | Only meaningful before posting |
| Account balance | Calculated from journal lines | Avoid a second source of truth |
| `company_id` | Add when a second legal entity is needed | Single company for now; offices separate the data |
| Office timezone | Nowhere | Not used; timestamps are stored in UTC |

## 14. Open decisions to confirm

| Decision | Current assumption |
|---|---|
| Closed-period reversals | Reversal is dated in the current open period |
| Re-closing a year after it is reopened | Not designed yet. A reopen reverses the closing journals, but a second `year_end_close` journal for the same office and year would hit the unique rule in rule 8. Decide the source reference for a re-close when the reopen workflow is built |
| Office code in journal numbers | Follows the voucher number decision in `office_design.md` |
| Archiving/partitioning policy | Not needed at start; revisit when the table is large |
| Source types after vouchers | `year_end_close` now; depreciation and EnoX added later using the same service |
| Period-balance summary table | Add only if reports become slow |

## 15. Final table list

| No. | Table | Purpose |
|---:|---|---|
| 1 | `acc_journals` | Immutable journal header |
| 2 | `acc_journal_lines` | Immutable debit and credit entries (the ledger) |

**Total: 2 journal tables.** The accounting core is 11 tables: `acc_accounts`, 5 voucher tables, these 2 journal tables, 2 calendar tables and `acc_offices`. `acc_exchange_rates` is still to be designed.
