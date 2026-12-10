# Voucher Management — Database Design

**System:** PFD Enorsia UK Ltd. Accounting System
**Module:** Accounting
**Status:** Revised proposed database design
**Related tables:** `acc_accounts` (Chart of Accounts, see `acc_accounts_schema.md`); `acc_offices` (see `office_design.md`); `acc_financial_years` and `acc_fiscal_periods` (see `financial_year_period_design.md`); `acc_journals` and `acc_journal_lines` (final ledger, see `journal_database_design.md`)

---

## 1. What is a voucher?

A **voucher** is the accounting record that documents a financial transaction. It records what happened, when, which office it arose in, and which Chart of Accounts accounts were affected.

The Chart of Accounts defines the accounts available to the company. A voucher records a transaction using those accounts.

Every posted voucher follows double-entry accounting:

> Total Debit = Total Credit

A voucher has two main parts:

1. **Voucher header:** general information about the transaction.
2. **Voucher lines:** the debit and credit entries.

A voucher may also have multiple supporting attachments.

## 2. Voucher categories and numbering

Four categories, twelve voucher types. Format: `PREFIX-YEAR-0001`.

### 2.1 Cash Vouchers

| Voucher type | Internal code | Prefix | Example |
|---|---|---|---|
| Cash Payment | `cash_payment` | CPV | `CPV-2026-0001` |
| Cash Receipt | `cash_receipt` | CRV | `CRV-2026-0001` |

Cash vouchers need a cash account (`cash_bank_type = 'cash'`). The company currently has only the two Lloyds bank accounts, so these types stay unused until the UK office handles physical cash (see section 13).

### 2.2 Bank Vouchers

| Voucher type | Internal code | Prefix | Example |
|---|---|---|---|
| Bank Payment | `bank_payment` | BPV | `BPV-2026-0001` |
| Bank Receipt | `bank_receipt` | BRV | `BRV-2026-0001` |

### 2.3 Journal Vouchers

| Voucher type | Internal code | Prefix | Example |
|---|---|---|---|
| Journal Income | `journal_income` | JIV | `JIV-2026-0001` |
| Journal Receivables | `journal_receivable` | JRV | `JRV-2026-0001` |
| Journal Payables | `journal_payable` | JPV | `JPV-2026-0001` |
| Journal Adjustments | `journal_adjustment` | JAV | `JAV-2026-0001` |

Journal vouchers record transactions or adjustments with **no immediate cash or bank movement**: credit income, amounts owed by customers, amounts owed to suppliers, depreciation, accruals, prepayments, corrections and opening balances. The BD month-end cost entry is a Journal Payables voucher (JPV) in the BD office.

**Accounting note:** Income, receivables and payables are not mutually exclusive. A credit sale can increase both Sales Revenue and Customer Receivables. The voucher type describes the business workflow; the voucher lines determine the actual debit and credit accounts.

### 2.4 Contra Vouchers

| Voucher type | Internal code | Prefix | Example |
|---|---|---|---|
| Cash to Bank | `contra_cash_to_bank` | CCBV | `CCBV-2026-0001` |
| Bank to Cash | `contra_bank_to_cash` | CBCV | `CBCV-2026-0001` |
| Bank to Bank | `contra_bank_to_bank` | CBBV | `CBBV-2026-0001` |
| Cash to Cash | `contra_cash_to_cash` | CCCV | `CCCV-2026-0001` |

Contra vouchers record transfers between the company's own cash and bank accounts. They are not income or expenses. Today the only contra voucher in use is **Bank to Bank (CBBV)** between the two Lloyds accounts.

Example: moving £5,000 from the Lloyds Expense account to the Lloyds Revenue account:

| Account | Debit | Credit |
|---|---:|---:|
| Lloyds - Revenue Account | £5,000 | — |
| Lloyds - Expense Account | — | £5,000 |

The user selects the source account, destination account and amount once. The system generates both lines.

**Important:**

- Source and destination must be cash/bank posting accounts (`acc_accounts.cash_bank_type` is not `NULL`) and must match the voucher type (e.g. `contra_bank_to_bank` needs two `bank` accounts).
- Both accounts must be allowed for the voucher's office. All cash and bank accounts belong to the UK office, so every contra voucher is a UK voucher.
- There are no transfers between UK and BD, and no inter-office workflow. Money sent to or received from PKCL is **not** a contra voucher (see 2.6).
- Cash, bank and contra vouchers are in GBP, because all cash and bank accounts are GBP Lloyds accounts. The account table has no currency column, so the application enforces this when the voucher is saved.

### 2.5 How each voucher type is entered

This is the key to keeping the user interface simple: the user enters only what the system cannot work out itself.

| Category | User selects | User enters lines | System generates |
|---|---|---|---|
| Cash / Bank Payment (CPV, BPV) | Cash/bank account (`cash_bank_account_id`) | The **debit** side (expense, payable, asset…) | One **credit** line on the cash/bank account for the balancing amount |
| Cash / Bank Receipt (CRV, BRV) | Cash/bank account (`cash_bank_account_id`) | The **credit** side (income, receivable…) and any deductions such as fees | One **debit** line on the cash/bank account for the balancing amount |
| Journal (JIV, JRV, JPV, JAV) | Nothing extra | **All** debit and credit lines | Nothing. Lines must **not** use cash/bank accounts |
| Contra (CCBV, CBCV, CBBV, CCCV) | Source (`cash_bank_account_id`), destination (`to_cash_bank_account_id`), amount | Nothing | Both lines (debit destination, credit source) |

Generated lines are flagged `is_system_generated = true`, cannot be edited by the user, and are rebuilt every time a draft is saved.

### 2.6 Which offices use which voucher types

| Office | Voucher types used | Typical transactions |
|---|---|---|
| UK (`10001`) | BPV, BRV, CBBV, JIV, JRV, JPV, JAV (cash types only if a cash account exists) | Bills paid from Lloyds, sales and Amex/Worldpay settlements, moving money between the two Lloyds accounts, PKCL loans, adjustments |
| BD (`10002`) | JPV, JAV | The month-end BD cost list (JPV), adjustments |

BD has no cash or bank account, so no cash, bank or contra voucher can be created in the BD office. This follows from the account rules and needs no extra check.

**PKCL loans** are ordinary UK bank vouchers. PKCL's HBL Bank UK account is not part of this system.

| Event | Voucher | Entry |
|---|---|---|
| PFD sends money to PKCL as a loan | BPV (UK) | User enters debit: Loan Receivable - PKCL. System credits the Lloyds account |
| PFD receives money from PKCL as a loan | BRV (UK) | User enters credit: Loan Payable - PKCL. System debits the Lloyds account |
| PFD pays PKCL for BD costs it paid earlier | BPV (UK) | User enters debit: the PKCL payable account (to be confirmed). System credits the Lloyds account |

---

## 3. Database overview

Five voucher-related tables:

| Table | Responsibility |
|---|---|
| `acc_voucher_types` | Defines the twelve system voucher types and their prefixes |
| `acc_vouchers` | Voucher header: one record per transaction |
| `acc_voucher_lines` | Debit and credit accounting entries |
| `acc_voucher_sequences` | Next numbering sequence per office, financial year and voucher type |
| `acc_voucher_attachments` | Metadata for supporting files attached to a voucher |

These reference existing tables:

- `acc_accounts` — Chart of Accounts (each posting account may be restricted to one office)
- `acc_offices` — the two offices (UK, BD) with internal code and default currency
- `acc_financial_years` — financial years (October to September)
- `acc_fiscal_periods` — twelve monthly periods per year, with open/closed status
- the application's users table (access is controlled by the existing role and permission system)

Do not create separate header or line tables per voucher type. All twelve types share the same structure.

**Vouchers vs journals:** vouchers are editable business documents (drafts, approvals, attachments). When a voucher is posted, the system copies it into the immutable journal tables, which are the ledger that all reports read. See `journal_database_design.md`.

---

## 4. Table: `acc_voucher_types`

Stores the predefined voucher types.

| Column | Suggested data type | Example | Purpose |
|---|---|---|---|
| `id` | BIGINT UNSIGNED, PK | `3` | Primary key |
| `code` | VARCHAR(30), UNIQUE | `bank_payment` | Stable internal identifier used by application logic |
| `name` | VARCHAR(100) | `Bank Payment` | Human-readable name |
| `group_code` | VARCHAR(20) | `bank` | Category: `cash`, `bank`, `journal` or `contra` |
| `prefix` | VARCHAR(10), UNIQUE | `BPV` | Prefix used to build voucher numbers |
| `is_active` | BOOLEAN | `true` | Whether users can create this type |
| `is_system` | BOOLEAN | `true` | Protected system-defined type |
| `sort_order` | SMALLINT UNSIGNED | `3` | Display order in the UI |
| `created_at` | TIMESTAMP, NULL | | Record creation time |
| `updated_at` | TIMESTAMP, NULL | | Last update time |

### Example records

| id | code | name | group_code | prefix |
|---:|---|---|---|---|
| 1 | `cash_payment` | Cash Payment | cash | CPV |
| 2 | `cash_receipt` | Cash Receipt | cash | CRV |
| 3 | `bank_payment` | Bank Payment | bank | BPV |
| 4 | `bank_receipt` | Bank Receipt | bank | BRV |
| 5 | `journal_income` | Journal Income | journal | JIV |
| 6 | `journal_receivable` | Journal Receivables | journal | JRV |
| 7 | `journal_payable` | Journal Payables | journal | JPV |
| 8 | `journal_adjustment` | Journal Adjustments | journal | JAV |
| 9 | `contra_cash_to_bank` | Cash to Bank | contra | CCBV |
| 10 | `contra_bank_to_cash` | Bank to Cash | contra | CBCV |
| 11 | `contra_bank_to_bank` | Bank to Bank | contra | CBBV |
| 12 | `contra_cash_to_cash` | Cash to Cash | contra | CCCV |

**Rules:**

- Seed these twelve records with a database seeder.
- Ordinary users cannot add, rename or delete system voucher types.
- A type can be deactivated, subject to historical-record protection.
- Prefixes are stable once vouchers have been issued.
- Application logic uses `group_code` (and `code` for contra) to decide the entry behaviour in section 2.5.
- The five cash-dependent types (1, 2, 9, 10, 12) need a cash account. Recommendation: seed them with `is_active = false` until a cash account exists, then activate them. This keeps the prefixes reserved without showing unusable types to users.

---

## 5. Table: `acc_vouchers` — Voucher Header

One row per voucher.

| Column | Suggested data type | Example | Purpose |
|---|---|---|---|
| `id` | BIGINT UNSIGNED, PK | `1001` | Primary key |
| `voucher_type_id` | BIGINT UNSIGNED, FK | `3` | References `acc_voucher_types.id` |
| `office_id` | BIGINT UNSIGNED, FK | `1` | References `acc_offices.id`; the office the transaction arose in. Must be an active office |
| `financial_year_id` | BIGINT UNSIGNED, FK | `2` | References `acc_financial_years.id`; derived from `voucher_date` |
| `fiscal_period_id` | BIGINT UNSIGNED, FK | `15` | References `acc_fiscal_periods.id`; derived from `voucher_date`. Required |
| `voucher_number` | VARCHAR(40), NULL | `BPV-2026-0001` | Official number. `NULL` while draft; assigned at posting. Unique within office |
| `voucher_date` | DATE | `2026-12-08` | Date of the business transaction |
| `currency_code` | CHAR(3) | `BDT` | **Chosen per voucher:** `GBP` or `BDT`. Defaults from the office currency but can be changed by the user |
| `exchange_rate_to_gbp` | DECIMAL(18,10) | `0.0066666667` | GBP per 1 unit of voucher currency. `1.0` for GBP. Base amount = amount × rate |
| `cash_bank_account_id` | BIGINT UNSIGNED, FK, NULL | `16` | References `acc_accounts.id`. Cash/bank vouchers: the cash/bank account. Contra: the source account. `NULL` for journal vouchers |
| `to_cash_bank_account_id` | BIGINT UNSIGNED, FK, NULL | `15` | Contra vouchers only: the destination account |
| `narration` | TEXT, NULL | `Office rent for December` | Overall explanation |
| `reference_number` | VARCHAR(100), NULL | `INV-2026-1045` | Supplier invoice, receipt, bank reference, etc. |
| `status` | VARCHAR(20) | `draft` | Workflow status |
| `reverses_voucher_id` | BIGINT UNSIGNED, FK, NULL | `1001` | Set on a reversal voucher; references the posted voucher it cancels out |
| `journal_id` | BIGINT UNSIGNED, FK, NULL | `7001` | References `acc_journals.id`; set in the posting transaction. `NULL` until posted |
| `created_by` | BIGINT UNSIGNED, FK | `15` | User who created the voucher |
| `submitted_by` | BIGINT UNSIGNED, FK, NULL | `15` | User who submitted it |
| `approved_by` | BIGINT UNSIGNED, FK, NULL | `8` | User who approved it |
| `posted_by` | BIGINT UNSIGNED, FK, NULL | `8` | User who posted it |
| `submitted_at` | TIMESTAMP, NULL | | Submission time |
| `approved_at` | TIMESTAMP, NULL | | Approval time |
| `posted_at` | TIMESTAMP, NULL | | Posting time |
| `created_at` | TIMESTAMP, NULL | | Record creation time |
| `updated_at` | TIMESTAMP, NULL | | Last update time |

**Constraints and indexes:**

- `UNIQUE (office_id, voucher_number)` — multiple `NULL` drafts are allowed.
- `INDEX (status, voucher_date)` and `INDEX (office_id, financial_year_id)` for reports and lists.
- `UNIQUE (reverses_voucher_id)` — a voucher can be reversed only once.
- `UNIQUE (journal_id)` — a voucher can have only one journal.
- `CHECK (status IN ('draft','submitted','approved','posted','rejected','cancelled'))`.
- `CHECK (currency_code IN ('GBP','BDT'))`.

### Example record

| Column | Value |
|---|---|
| `id` | `1001` |
| `voucher_type_id` | `3` (Bank Payment) |
| `office_id` | `1` (UK Office, code `10001`) |
| `financial_year_id` | `2` (FY 2026–2027) |
| `fiscal_period_id` | `15` (December 2026) |
| `voucher_number` | `BPV-2026-0001` |
| `voucher_date` | `2026-12-08` |
| `currency_code` | `GBP` |
| `exchange_rate_to_gbp` | `1.0000000000` |
| `cash_bank_account_id` | `16` (Lloyds - Expense Account) |
| `narration` | `Office rent for December` |
| `reference_number` | `RENT-DEC-2026` |
| `status` | `posted` |
| `journal_id` | `7001` |
| `created_by` / `approved_by` / `posted_by` | `15` / `8` / `8` |

### Important column explanations

**`voucher_type_id`** — references the type instead of storing the prefix or name. The application reads the prefix from `acc_voucher_types`.

**`office_id`** — the office where the transaction arose, not who holds the money. Its currency is only the *default* for `currency_code`. The office must be active. Every line account must be allowed for this office (section 6, rule 11). The journal and journal lines copy this `office_id` at posting.

**`currency_code` and `exchange_rate_to_gbp`** — PFD Enorsia vouchers are in BDT or GBP, selected per voucher. GBP is the base currency. The rate is stored on the voucher so historical GBP reports never change when rates are updated later. Rules:

- `GBP` → rate must be `1`.
- `BDT` → a rate is required; block saving or posting if it is missing or zero.
- If an approved monthly rate table exists (`acc_exchange_rates`, still to be designed), use it to suggest the rate, but still store the applied rate on the voucher.
- Cash, bank and contra vouchers are GBP (section 2.4). BDT is used on BD journal vouchers.

**`cash_bank_account_id` / `to_cash_bank_account_id`** — required according to voucher type (section 2.5). Must reference an active posting account whose `cash_bank_type` is not `NULL`, matches the voucher type, and is allowed for the voucher's office. Both columns stay `NULL` on journal vouchers.

**`financial_year_id` and `fiscal_period_id`** — the financial year runs 1 October to 30 September (see `financial_year_period_design.md`). Both are set from `voucher_date` when the voucher is saved and recalculated if the date changes. The period must belong to the selected year. Posting needs both the period and the year to be open. The calendar is company-wide, so a closed period is closed for both offices.

**`voucher_number`** — assigned at posting, never at draft. See section 7 for the year segment. The number is unique per office; whether to add the office code to the number is an open decision (section 13).

**`reverses_voucher_id`** — see section 11 (reversals).

**`journal_id`** — links the voucher to the immutable journal created when it was posted. A voucher with `status = posted` always has a `journal_id`; any other status has `NULL`.

**`status`:**

| Status | Meaning |
|---|---|
| `draft` | Being created or edited |
| `submitted` | Submitted and waiting for approval |
| `approved` | Approved and waiting to be posted |
| `posted` | Journal created; voucher is locked |
| `rejected` | Rejected during approval |
| `cancelled` | Cancelled before posting |

The workflow can be shortened if the company does not need separate approval (for example `draft → posted` for authorized users). Keep the status column and the audit columns either way. A posted voucher is never silently edited or deleted. Who may create, approve or post is controlled by the existing role and permission system.

---

## 6. Table: `acc_voucher_lines` — Voucher Details

The actual double-entry entries. A voucher normally has two or more lines. Each line references a posting account in `acc_accounts`.

| Column | Suggested data type | Example | Purpose |
|---|---|---|---|
| `id` | BIGINT UNSIGNED, PK | `5001` | Primary key |
| `voucher_id` | BIGINT UNSIGNED, FK | `1001` | References `acc_vouchers.id` |
| `line_number` | SMALLINT UNSIGNED | `1` | Order of the line within the voucher |
| `account_id` | BIGINT UNSIGNED, FK | `25` | References `acc_accounts.id`; the account affected |
| `description` | VARCHAR(255), NULL | `December office rent` | Explanation specific to this line |
| `debit_amount` | DECIMAL(20,4) | `1000.0000` | Debit in voucher currency |
| `credit_amount` | DECIMAL(20,4) | `0.0000` | Credit in voucher currency |
| `debit_base_amount` | DECIMAL(20,4) | `1000.0000` | Debit converted to GBP |
| `credit_base_amount` | DECIMAL(20,4) | `0.0000` | Credit converted to GBP |
| `is_system_generated` | BOOLEAN | `false` | `true` for the cash/bank line or contra lines built by the system |
| `created_at` | TIMESTAMP, NULL | | Record creation time |
| `updated_at` | TIMESTAMP, NULL | | Last update time |

A line has no office column of its own: its office is the voucher's `office_id`.

**Constraints and indexes:**

- `UNIQUE (voucher_id, line_number)`
- `INDEX (account_id)` — finds where an account is used in vouchers (for example before deactivating it). Ledger reports use `acc_journal_lines`, not this table.
- `CHECK (debit_amount >= 0 AND credit_amount >= 0)` and `CHECK ((debit_amount > 0) <> (credit_amount > 0))` — one side only, never both, never zero on both.

### Example: Bank Payment of £1,000 for office rent (UK)

The user enters **one** line; the system generates the bank line.

| Line | Account | Debit | Credit | Generated |
|---:|---|---:|---:|---|
| 1 | Rent Expense | £1,000 | £0 | No |
| 2 | Lloyds - Expense Account | £0 | £1,000 | Yes |
| | **Total** | **£1,000** | **£1,000** | |

### Example: BD month-end costs, Journal Payables voucher (BDT)

Office BD, currency BDT, rate £1 = BDT 150 (`exchange_rate_to_gbp` ≈ 0.0066666667). The user enters all lines from the cost list; nothing is generated.

| Line | Account | Debit (BDT) | Credit (BDT) | Debit (GBP) | Credit (GBP) |
|---:|---|---:|---:|---:|---:|
| 1 | Salaries Expense | 300,000 | 0 | 2,000 | 0 |
| 2 | Rent Expense | 60,000 | 0 | 400 | 0 |
| 3 | Utilities Expense | 15,000 | 0 | 100 | 0 |
| 4 | Payable to PKCL - BD Costs *(account to be confirmed)* | 0 | 375,000 | 0 | 2,500 |
| | **Total** | **375,000** | **375,000** | **2,500** | **2,500** |

All four accounts must be available to the BD office (`office_id` is `NULL` or BD).

### Example: Amex/Worldpay settlement (fee deducted before payment)

A Bank Receipt into the Lloyds Expense account. Gross sales £1,000, fee £20, paid £980. The user enters two lines; the system generates the bank line as the balancing amount.

| Line | Account | Debit | Credit | Generated |
|---:|---|---:|---:|---|
| 1 | Sales Revenue | £0 | £1,000 | No |
| 2 | Payment Processing Fees | £20 | £0 | No |
| 3 | Lloyds - Expense Account | £980 | £0 | Yes |
| | **Total** | **£1,000** | **£1,000** | |

(The credit line may be a receivable instead of Sales Revenue if the sale was already recorded by a Journal Income/Receivable voucher. The voucher structure supports either.)

### Rounding policy

Each line's base amount = line amount × voucher rate, rounded to 4 decimals. If total base debit and base credit then differ by a rounding amount, adjust the system-generated line (or, for journal vouchers, the largest line) by the difference so GBP totals balance exactly.

### Validation rules

1. Each line has a positive debit **or** a positive credit, never both.
2. Each line references an active posting account (`is_group = false`).
3. Group accounts never receive voucher lines.
4. Total debit equals total credit in voucher currency.
5. Total GBP debit equals total GBP credit after the rounding policy.
6. A voucher needs at least two valid lines before posting.
7. `line_number` preserves entry order.
8. Cash/bank/contra vouchers: generated lines are created by the system from section 2.5 and cannot be edited by the user.
9. Lines entered by the user on cash and bank vouchers must not use cash/bank accounts. Moving money between the company's own cash/bank accounts must use a contra voucher. Money sent to or received from PKCL is not a contra: it uses a PKCL loan account.
10. Journal vouchers must not contain any account with a non-`NULL` `cash_bank_type`.
11. **Office check:** every line account (and the cash/bank accounts in the header) must have `office_id` equal to the voucher's `office_id`, or `NULL` (both offices). The account picker lists only allowed accounts. Checked at entry and again at posting.
12. Cash, bank and contra vouchers are GBP with rate `1`.

---

## 7. Table: `acc_voucher_sequences`

Manages automatic numbering. A separate sequence exists for each combination of **office + financial year + voucher type**.

| Column | Suggested data type | Example | Purpose |
|---|---|---|---|
| `id` | BIGINT UNSIGNED, PK | `1` | Primary key |
| `office_id` | BIGINT UNSIGNED, FK | `1` | Office owning the sequence |
| `financial_year_id` | BIGINT UNSIGNED, FK | `2` | Financial year for the sequence |
| `voucher_type_id` | BIGINT UNSIGNED, FK | `3` | Voucher type (prefix) |
| `last_number` | BIGINT UNSIGNED | `15` | Last number assigned |
| `created_at` | TIMESTAMP, NULL | | Record creation time |
| `updated_at` | TIMESTAMP, NULL | | Last update time |

Add: `UNIQUE (office_id, financial_year_id, voucher_type_id)`

### Example records

| Office | Voucher type | Financial year | Last number |
|---|---|---|---:|
| UK | Bank Payment (BPV) | FY 2026–2027 (label 2026) | 15 |
| UK | Bank Receipt (BRV) | FY 2026–2027 (label 2026) | 12 |
| UK | Bank to Bank (CBBV) | FY 2026–2027 (label 2026) | 4 |
| Bangladesh | Journal Payables (JPV) | FY 2026–2027 (label 2026) | 3 |

The next UK Bank Payment number is `BPV-2026-0016`. Rows are created on first use, so offices and types that are not used (for example BD cash vouchers) never get a row.

### Numbering rules

1. Each voucher type, office and financial year has its own sequence.
2. Use four digits initially (`0001`); the number may grow beyond four digits.
3. Assign the number **when the voucher is posted**.
4. Never reuse an issued number, including numbers of reversed vouchers.
5. Generate numbers inside a database transaction and lock the sequence row (`SELECT ... FOR UPDATE`) to prevent duplicates under concurrent posting. In Laravel use `DB::transaction()` with `lockForUpdate()`.
6. **Year segment (decision required):** The year in `BPV-2026-0001` comes from the voucher's financial year. The financial year runs 1 October to 30 September (for example FY 2026–2027), so it does not equal the calendar year. The label is stored in `acc_financial_years.year_label` and numbering simply reads it. The examples use the start year (`2026`); confirm with management whether to use the start or end year, because it must not change once numbers are issued.
7. **Office in the number (decision required):** because sequences are per office, UK and BD can both issue `JPV-2026-0001`. Either keep the number as is and show an office column wherever numbers are listed, or add the office code (for example `10002-JPV-2026-0001`). See `office_design.md`.

---

## 8. Table: `acc_voucher_attachments`

Metadata for supporting documents. One voucher can have multiple attachments.

| Column | Suggested data type | Example | Purpose |
|---|---|---|---|
| `id` | BIGINT UNSIGNED, PK | `1` | Primary key |
| `voucher_id` | BIGINT UNSIGNED, FK | `1001` | References `acc_vouchers.id` |
| `file_name` | VARCHAR(255) | `rent-invoice-dec-2026.pdf` | Original/display filename |
| `file_path` | VARCHAR(500) | `accounting/vouchers/1001/abc123.pdf` | Private storage path; not a public URL |
| `mime_type` | VARCHAR(100) | `application/pdf` | File content type |
| `file_size` | BIGINT UNSIGNED | `245760` | File size in bytes |
| `uploaded_by` | BIGINT UNSIGNED, FK | `15` | User who uploaded the file |
| `created_at` | TIMESTAMP, NULL | | Upload time |

### Attachment rules

- Allow multiple attachments per voucher.
- Initially support PDF, JPG, JPEG and PNG.
- Validate file type and size on the server.
- Store files in private storage (Laravel `local` disk), never in a public directory.
- Authorize viewing and downloading with accounting permissions.
- Allow uploads while the voucher is draft or another permitted pre-posting state.
- Keep attachments after posting; removal from a posted voucher needs a special permission and an audit record.

---

## 9. How the tables relate

```text
acc_voucher_types
       | 1
       | many
acc_vouchers ---------------- acc_voucher_sequences
       |                      (office + financial year + type)
       | 1
       | many
acc_voucher_lines
       | many
       | 1
acc_accounts   (lines: account_id;
                header: cash_bank_account_id, to_cash_bank_account_id)
       |
       | office_id (nullable) -> acc_offices   (NULL = both offices)

acc_vouchers 1 ---- many acc_voucher_attachments
acc_vouchers 1 ---- 0..1 acc_vouchers (reverses_voucher_id)
acc_vouchers 1 ---- 0..1 acc_journals (journal_id, set at posting)
```

Additional relationships:

- `acc_vouchers.office_id` → `acc_offices.id`
- `acc_vouchers.financial_year_id` → `acc_financial_years.id`
- `acc_vouchers.fiscal_period_id` → `acc_fiscal_periods.id`
- `acc_voucher_sequences.office_id` → `acc_offices.id`
- user reference columns → users table

---

## 10. End-to-end example: Create and post a Bank Payment Voucher

The UK office pays £1,000 office rent from the Lloyds Expense account.

### Step 1 — Create the voucher

| Field | Value |
|---|---|
| Voucher type | Bank Payment |
| Office | UK |
| Date | 8 December 2026 (sets FY 2026–2027 and December 2026) |
| Currency | GBP |
| Bank account | Lloyds - Expense Account |
| Narration | December office rent |
| Reference | RENT-DEC-2026 |

Saved as a draft. No official number yet.

### Step 2 — Add accounting lines

The user enters: Rent Expense, debit £1,000. The system generates: Lloyds - Expense Account, credit £1,000, and confirms debit equals credit.

### Step 3 — Upload supporting documents

Attach the supplier invoice and payment confirmation. Metadata goes to `acc_voucher_attachments`; files go to private storage.

### Step 4 — Submit and approve

The voucher moves through the configured approval workflow (or is skipped if the company chooses direct posting).

### Step 5 — Post the voucher

In **one database transaction** the system:

1. Confirms the office is active, the voucher date is inside its period, and both the period and the financial year are open.
2. Revalidates accounts (active, posting, cash/bank rules, allowed for the voucher's office), lines, totals and the exchange rate.
3. Locks and increments the correct sequence row (office + financial year + type).
4. Generates `BPV-2026-0001`.
5. Creates the immutable journal (`acc_journals`) with the voucher's `office_id`, financial year and period, and copies the voucher lines into `acc_journal_lines` with the same `office_id`.
6. Verifies that the journal debit equals credit.
7. Sets `status = posted`, `voucher_number`, `journal_id`, `posted_by` and `posted_at`.

After posting, the voucher and its lines are locked, and the journal is the official accounting record.

---

## 11. Posting, journals and reversals

**Design decision:** vouchers are the entry channel; **journals are the ledger.**

- Posting copies the voucher into `acc_journals` and `acc_journal_lines` in one database transaction (steps in section 10 and in `journal_database_design.md`).
- Journals are insert-only. A posted voucher and its lines are locked in the application; the journal is protected by database permissions and triggers.
- **All reports** (Trial Balance, account statements, VAT, cash flow) read the journal tables only. They never read voucher tables, so drafts cannot leak into reports. Office reports filter on the journal line's `office_id`.
- **Reversals:** to correct a posted voucher, create a new voucher of the same type and **office** with `reverses_voucher_id` set to the original. The system copies the lines with debit and credit swapped (copied lines are not regenerated). The reversal has its own date, which must fall in an open period (the original's period may already be closed). It goes through normal approval and posting and receives its own number. Posting it creates a reversal journal with `reverses_journal_id` set to the original journal. A voucher can be reversed once, and a reversal voucher cannot itself be reversed. After reversing, post a new correct voucher.
- **Opening balances:** enter as Journal Adjustment vouchers dated on the first day of the financial year, with narration "Opening balance", in the office the balance belongs to (UK for bank balances, BD for BD balances, if any). Enter them **only for the first financial year of the manually entered history**. For later years, balance sheet accounts carry forward from the earlier years' journals and the year-end closing journals, so a second opening voucher would double the balances. The last four years of data (entered manually) use the same voucher types with the correct historical financial year; each year must exist and be open while its vouchers are entered.
- **System sources** create journals directly through the same posting service, not through vouchers: depreciation runs, EnoX imports, and the **year-end closing journals** (one per office per year, see `financial_year_period_design.md`).

---

## 12. Important implementation rules

1. **One common structure:** all twelve voucher types use the same header and line tables.
2. **Double-entry validation:** every posted voucher balances in voucher currency and in GBP.
3. **Posting accounts only:** lines may reference only active posting accounts that are allowed for the voucher's office (`office_id` is `NULL` or equal to the voucher's office).
4. **Cash/bank control:** cash, bank and contra vouchers use only accounts with the right `cash_bank_type`; journal vouchers use none. Because all cash and bank accounts belong to the UK office, these vouchers are UK vouchers, and BD vouchers are journal vouchers only.
5. **Currency:** voucher currency (BDT or GBP) is chosen per voucher; the applied GBP rate is stored on the voucher. Cash, bank and contra vouchers are GBP.
6. **Period control:** the voucher date must fall inside its period and financial year, and posting needs both the period and the year to be open. The calendar is company-wide, so closing a period closes it for both offices.
7. **Numbering safety:** official numbers are generated transactionally with row locking, at posting, per office, financial year and type.
8. **Auditability:** keep who created, submitted, approved and posted each voucher, and when.
9. **Posted-record protection:** use reversals, never silent edits.
10. **Attachment security:** private storage and permission-protected downloads.
11. **Entry automation:** generate cash/bank and contra lines from the header (section 2.5).
12. **No duplicate totals:** calculate voucher totals from lines; do not store totals on the header unless a documented performance need appears.
13. **Journals are the ledger:** reports read `acc_journals` and `acc_journal_lines` only; vouchers are never used as report sources.
14. **One posting service:** only the posting service writes journals, inside the posting transaction.
15. **Office on every voucher:** every voucher has an active `office_id`, copied to its journal and journal lines at posting.
16. **Access:** who may create, approve or post vouchers is handled by the existing role and permission system. There is no office-user table.

## 13. Open decisions to confirm with management

| Decision | Why it matters | Current assumption |
|---|---|---|
| Year label in voucher numbers (financial-year start or end year) | Defines the number format and sequence reset | Read from `acc_financial_years.year_label`; examples assume start year |
| Office code in voucher numbers | Sequences are per office, so UK and BD can issue the same number | Keep `JPV-2026-0001` and show an office column; or prefix the office code (`10002-JPV-2026-0001`) |
| Credit account for BD month-end costs | Decides the account and whether the voucher is JPV | Journal Payables (JPV) in the BD office, credited to a PKCL payable account, to be confirmed |
| PKCL payable and PKCL loans: separate or netted | Both are owed to or by PKCL | Separate accounts; netting decided with management |
| Exchange rate for BD costs | One rate per voucher or per cost date | One monthly rate per voucher; `acc_exchange_rates` still to be designed |
| Cash vouchers (CPV, CRV, CCBV, CBCV, CCCV) | Need a cash account; only the two Lloyds accounts exist | Seed as inactive until a cash account exists |
| Approval workflow | Number of steps and who approves | Statuses kept; can be shortened to direct posting |
| Account code ranges (Assets 100, Liabilities 500 in management's draft) | Needed before seeding the COA | Illustrative codes only in the docs |

Settled by the office and COA designs: there are no UK-BD transfers, accounts can be restricted to one office with `acc_accounts.office_id` (no mapping table), and PKCL loans go through Lloyds bank vouchers.

## 14. Final table list

| No. | Table | Purpose |
|---:|---|---|
| 1 | `acc_voucher_types` | Predefined voucher types and prefixes |
| 2 | `acc_vouchers` | Voucher header |
| 3 | `acc_voucher_lines` | Debit and credit entries of the voucher (editable until posted) |
| 4 | `acc_voucher_sequences` | Automatic voucher numbering |
| 5 | `acc_voucher_attachments` | Supporting document metadata |

**Total: 5 voucher-related tables**, connected to the Chart of Accounts, offices, financial years, accounting periods and users.

Posted entries are stored in the 2 journal tables (`acc_journals`, `acc_journal_lines`) described in `journal_database_design.md`.
