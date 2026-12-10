# Step 2 — Chart of Accounts (COA): Database Design

**System:** PFD Enorsia UK Ltd. Accounting System
**Status:** Revised proposed database design
**Depends on:** `acc_offices` (see `office_design.md`). Create it before `acc_accounts`
**Next steps:** Voucher Management (`voucher_database_design.md`), then Journal Management (`journal_database_design.md`)

## 1. Purpose

The `acc_accounts` table stores the Chart of Accounts (COA) for the PFD Enorsia UK Ltd accounting system.

It supports the five main account types:

1. Assets
2. Liabilities
3. Income
4. Expenses
5. Equity (Capital)

The table uses a parent-child hierarchy. Group accounts organize the chart, while posting accounts receive voucher lines.

## 2. Table: `acc_accounts`

| Column | Suggested data type | Example | Purpose |
|---|---|---|---|
| `id` | BIGINT UNSIGNED, PK | `15` | Primary key |
| `account_code` | VARCHAR(30), UNIQUE | `100-001-002-001` | Unique account code |
| `account_name` | VARCHAR(150) | `Lloyds Bank - Revenue Account` | Account name |
| `parent_id` | BIGINT UNSIGNED, NULL | `12` | Parent account ID; references `acc_accounts.id`. `NULL` for a root account |
| `account_type` | VARCHAR(20) | `asset` | Main classification: `asset`, `liability`, `equity`, `income`, `expense` |
| `normal_balance` | VARCHAR(10) | `debit` | Normal balance side: `debit` or `credit` |
| `level` | TINYINT UNSIGNED | `4` | Hierarchy depth (root = 1). Derived from the parent; keep in sync |
| `is_group` | BOOLEAN | `false` | `true` = grouping account; `false` = posting account |
| `cash_bank_type` | VARCHAR(10), NULL | `bank` | `cash` or `bank` for cash/bank posting accounts; `NULL` for every other account |
| `office_id` | BIGINT UNSIGNED, NULL | `1` | **New.** Office the account belongs to; references `acc_offices.id`. **`NULL` = available to both offices** |
| `is_active` | BOOLEAN | `true` | Whether the account can be used for new entries |
| `description` | TEXT, NULL | `Main GBP revenue account` | Optional account details |
| `is_system` | BOOLEAN | `false` | Identifies protected system-defined accounts |
| `created_at` | TIMESTAMP, NULL | | Creation timestamp |
| `updated_at` | TIMESTAMP, NULL | | Last update timestamp |

### Why `cash_bank_type` exists

Cash, bank and contra vouchers must restrict one side of the entry to real cash or bank accounts. Without a flag, the system cannot tell the *Lloyds Bank* account from *Office Rent Expense*, so a user could pick any posting account as the "bank". One nullable column solves this without a separate bank table.

- `cash` — physical cash accounts (Cash in Hand, Petty Cash), only if the UK office handles physical cash.
- `bank` — bank accounts (Lloyds Revenue Account, Lloyds Expense Account).
- `NULL` — all other accounts.

Bank-specific details (sort code, account number) are not needed yet. If reconciliation is added later, create a separate `acc_bank_accounts` table that references `acc_accounts.id`.

### Why `office_id` exists, and which level holds it

PFD Enorsia is one company with two offices (UK and BD), sharing one chart. `office_id` says where an account is used:

| Value | Meaning | Example |
|---|---|---|
| UK office | Only UK vouchers can use it | Lloyds Revenue / Expense accounts |
| BD office | Only BD vouchers can use it | A BD-only expense account |
| `NULL` | Both offices can use it | Salaries Expense, payables, PKCL loans |

**Only posting accounts (`is_group = false`) hold an office. Group accounts always have `office_id = NULL`.**

- Only posting accounts receive voucher lines, so only they need the restriction.
- A group such as *Cash* or *Expenses* often contains accounts from different offices, so a group has no single office.
- Setting it only on the leaf avoids keeping parent and child values in sync. The UI can still offer "apply to all children" when creating several accounts at once; it simply copies the value onto each posting account.

### Recommended SQL

```sql
CREATE TABLE acc_accounts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    account_code VARCHAR(30) NOT NULL,
    account_name VARCHAR(150) NOT NULL,
    parent_id BIGINT UNSIGNED NULL,
    account_type VARCHAR(20) NOT NULL,
    normal_balance VARCHAR(10) NOT NULL,
    level TINYINT UNSIGNED NOT NULL DEFAULT 1,
    is_group BOOLEAN NOT NULL DEFAULT TRUE,
    cash_bank_type VARCHAR(10) NULL,
    office_id BIGINT UNSIGNED NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    description TEXT NULL,
    is_system BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    CONSTRAINT uq_acc_accounts_account_code UNIQUE (account_code),
    CONSTRAINT fk_acc_accounts_parent
        FOREIGN KEY (parent_id) REFERENCES acc_accounts(id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_acc_accounts_office
        FOREIGN KEY (office_id) REFERENCES acc_offices(id),

    CONSTRAINT chk_acc_accounts_type
        CHECK (account_type IN ('asset', 'liability', 'income', 'expense', 'equity')),
    CONSTRAINT chk_acc_accounts_normal_balance
        CHECK (normal_balance IN ('debit', 'credit')),
    CONSTRAINT chk_acc_accounts_cash_bank_type
        CHECK (cash_bank_type IS NULL OR cash_bank_type IN ('cash', 'bank'))
);
```

> `CHECK` constraint enforcement depends on the MySQL version. Keep equivalent Laravel validation and service-level validation even when database constraints are present.
>
> The office rules (section 8, rules 18 to 22) are enforced in the service layer, not with `CHECK`: MySQL restricts `CHECK` constraints on columns that are part of a foreign key.

## 3. The five account types

The COA must support all five main account types. These are values of `account_type`, not separate tables.

| Account type | Normal balance | What it represents | Examples |
|---|---|---|---|
| `asset` | Debit | What the company owns or controls | Cash, bank, inventory, receivables, equipment |
| `liability` | Credit | What the company owes | Supplier payables, loans, VAT payable, accrued expenses |
| `equity` | Credit | Owners' interest in the company | Share capital, retained earnings, owner contributions |
| `income` | Credit | Revenue earned by the company | Sales revenue, service income, other operating income |
| `expense` | Debit | Costs incurred to operate the company | Salaries, rent, utilities, delivery costs, depreciation expense, payment-processing fees |

The normal balance is the usual side on which an account increases. It is not a restriction that prevents the account from ever having the opposite balance.

### Contra-account exceptions

Some accounts have a normal balance opposite to the usual balance for their account type:

| Account | Account type | Normal balance | Explanation |
|---|---|---|---|
| Accumulated Depreciation | `asset` | Credit | Reduces the carrying value of fixed assets |
| Sales Returns | `income` | Debit | Reduces sales revenue |
| Drawings / Owner Withdrawals (where applicable) | `equity` | Debit | Reduces owner's equity |

Store `normal_balance` on each account. Do not calculate it exclusively from `account_type`.

## 4. Group accounts and posting accounts

`is_group` distinguishes accounts used to organize the COA from accounts that can receive voucher lines.

- `is_group = true`: Group account. It can have child accounts, cannot be selected directly in a voucher line, and has `office_id = NULL`.
- `is_group = false`: Posting account. It can receive voucher lines, must not have child accounts, and may carry an `office_id`.

Example:

```text
100-000-000-000  Assets                              Group
└── 100-001-000-000  Current Assets                  Group
    ├── 100-001-001-000  Cash                        Group
    │   └── 100-001-001-001  Cash in Hand - UK       Posting  (cash, UK)   only if UK handles physical cash
    └── 100-001-002-000  Bank                        Group
        ├── 100-001-002-001  Lloyds - Revenue (GBP)  Posting  (bank, UK)
        └── 100-001-002-002  Lloyds - Expense (GBP)  Posting  (bank, UK)
```

There is no BD cash or bank account: BD has no money accounts in this system. The same hierarchy approach applies to Liabilities, Equity, Income and Expenses.

**Important:** A posting account is normally a leaf (last-level) account. An account with children must be a group account. Do not allow a group account to receive voucher lines.

## 5. Example accounts across all five types

These are illustrative examples to show how the table supports the full COA. They are not a final approved account-code list. In the Office column, "both" means `office_id = NULL`.

| Account code (illustrative) | Account name | Type | Normal balance | `is_group` | `cash_bank_type` | Office |
|---|---|---|---|---|---|---|
| `100-000-000-000` | Assets | `asset` | debit | true | NULL | both |
| `100-001-000-000` | Current Assets | `asset` | debit | true | NULL | both |
| `100-001-001-001` | Cash in Hand - UK (if used) | `asset` | debit | false | `cash` | UK |
| `100-001-002-001` | Lloyds - Revenue Account | `asset` | debit | false | `bank` | UK |
| `100-001-002-002` | Lloyds - Expense Account | `asset` | debit | false | `bank` | UK |
| `100-002-001-001` | Inventory | `asset` | debit | false | NULL | both |
| `100-002-002-001` | Loan Receivable - PKCL | `asset` | debit | false | NULL | both |
| `100-003-001-001` | IT Equipment | `asset` | debit | false | NULL | both |
| `100-003-007-000` | Accumulated Depreciation | `asset` | credit | true | NULL | both |
| `100-003-007-004` | Accumulated Depreciation - IT Equipment | `asset` | credit | false | NULL | both |
| `200-000-000-000` | Liabilities | `liability` | credit | true | NULL | both |
| `200-001-001-001` | Trade Payables | `liability` | credit | false | NULL | both |
| `200-001-002-001` | Loan Payable - PKCL | `liability` | credit | false | NULL | both |
| `200-001-003-001` | Payable to PKCL - BD Costs *(to be confirmed)* | `liability` | credit | false | NULL | both |
| `200-002-001-001` | VAT Payable | `liability` | credit | false | NULL | both |
| `300-000-000-000` | Equity | `equity` | credit | true | NULL | both |
| `300-001-001-001` | Share Capital | `equity` | credit | false | NULL | both |
| `300-002-001-001` | Retained Earnings | `equity` | credit | false | NULL | both |
| `400-000-000-000` | Income | `income` | credit | true | NULL | both |
| `400-001-001-001` | Sales Revenue | `income` | credit | false | NULL | both |
| `400-002-001-001` | Other Income | `income` | credit | false | NULL | both |
| `500-000-000-000` | Expenses | `expense` | debit | true | NULL | both |
| `500-001-001-001` | Salaries Expense | `expense` | debit | false | NULL | both |
| `500-002-001-001` | Rent Expense | `expense` | debit | false | NULL | both |
| `500-003-001-001` | Depreciation Expense | `expense` | debit | false | NULL | both |
| `500-004-001-001` | Payment Processing Fees | `expense` | debit | false | NULL | both |

PKCL's HBL Bank UK account is **not** in the chart: it belongs to PKCL. Loans are recorded against the PKCL loan accounts through Lloyds bank vouchers (see `office_design.md`).

> **Code-range warning:** Management's draft chart uses `100-xxx` for Assets and `500-xxx` for Liabilities. The examples above use `200` for Liabilities and `500` for Expenses. Because Income, Expense and Equity charts are not yet drafted, finalize one numbering scheme with management **before** seeding real accounts. The table design does not depend on the choice.

## 6. Currency: why it is not in `acc_accounts`

Do not add a mandatory `currency` column to the general COA table.

An account describes the kind of ledger account; a voucher records the currency and amount used in a particular transaction. PFD Enorsia vouchers are in **BDT or GBP**, chosen per voucher. **GBP is the base (reporting) currency.**

Currency is handled in the voucher design:

- Transaction currency (GBP or BDT), selected on each voucher
- Transaction amount (debit/credit on each line)
- Base-currency (GBP) amount on each line
- Exchange rate used, stored on the voucher

The office default currency only suggests the default; it does not restrict the voucher currency.

## 7. Debit and credit: why they are not columns here

Do not add `debit_amount` or `credit_amount` columns to `acc_accounts`. Debit and credit amounts belong to voucher lines because they describe individual transactions, not permanent properties of an account.

For example, when the company records depreciation:

| Account | Debit | Credit |
|---|---:|---:|
| Depreciation Expense | £2,000 | |
| Accumulated Depreciation - IT Equipment | | £2,000 |

The account records its type and normal balance. The voucher line records the actual debit or credit amount.

## 8. Business rules and validation

1. `account_code` must be unique.
2. `parent_id` must reference an existing account, or be `NULL` for a root account.
3. An account cannot be its own parent.
4. Prevent circular parent-child relationships.
5. A group account (`is_group = true`) cannot receive voucher lines.
6. A posting account (`is_group = false`) cannot have child accounts.
7. An inactive account cannot be used for new voucher lines.
8. An account with journal lines must not be deleted; deactivate it instead.
9. Child accounts must have the same `account_type` as their parent.
10. `normal_balance` may differ from the usual balance for the account type only for contra accounts.
11. `level` is derivable from the parent relationship; recalculate it when an account is created or moved.
12. Protect system-defined accounts from unauthorized edits or deletion.
13. Voucher posting must validate that every selected account is active, is a posting account, and is allowed for the voucher's office (rule 21).
14. `cash_bank_type` may be set only when `is_group = false` and `account_type = 'asset'`; it must be `NULL` otherwise.
15. Do not change `cash_bank_type` on an account that already has posted voucher lines.
16. Cash/bank vouchers and contra vouchers may use only accounts where `cash_bank_type` is not `NULL` (and matches the voucher type: `cash` for cash vouchers, `bank` for bank vouchers).
17. Once an account has journal lines, do not change its `account_type`, `normal_balance` or `parent_id`. Create a new account and reclassify through a journal adjustment instead.
18. `office_id` is nullable. `NULL` means the account can be used by both offices.
19. Group accounts must have `office_id = NULL`. Only posting accounts may carry an office.
20. A cash or bank account (`cash_bank_type` not `NULL`) must have `office_id` set. Today that is the UK office, because all cash and bank accounts are UK accounts.
21. A voucher line may only use an account whose `office_id` is `NULL` or equals the voucher's `office_id`. Check at entry and again at posting. The account picker on a voucher lists only allowed accounts.
22. `office_id` can be changed to `NULL` (widened) at any time. It can be set to a specific office or changed to another office only if the account has no posted lines from any other office.

For stronger integrity, enforce rules in the application/service layer as well as with database constraints where practical. A normal foreign key cannot enforce all hierarchy rules by itself.

### Office access to accounts

Accounts are shared by default (`office_id = NULL`). Restricting an account to one office is a single column on the account; no mapping table is needed. This replaces the earlier idea of an `acc_office_accounts` table.

Reports filter on the office of the **transaction** (`acc_journal_lines.office_id`), not on the account's office. The account's office is an entry guard, not a reporting dimension.

## 9. Fields deliberately excluded from this table

| Field | Where it belongs | Reason |
|---|---|---|
| Debit amount | Voucher line and journal line | Transaction value |
| Credit amount | Voucher line and journal line | Transaction value |
| Posted entries / ledger | Journal tables | Immutable record read by all reports |
| Transaction currency | Voucher header | Chosen per voucher (BDT or GBP) |
| Exchange rate | Voucher header | Rate applied to the whole voucher |
| Office default currency | Office table | Office-level setting |
| Bank sort code / account number | Future `acc_bank_accounts` table | Only needed for reconciliation |
| Depreciation rate / useful life | Fixed-asset register or depreciation policy | Asset-specific information |

## 10. Final design decision

The `acc_accounts` table will:

- Support Assets, Liabilities, Equity, Income and Expenses.
- Use one parent-child table for the full Chart of Accounts.
- Store `account_type` and `normal_balance` for each account.
- Use `is_group` to distinguish grouping accounts from posting accounts.
- Use `cash_bank_type` to identify cash and bank posting accounts for cash, bank and contra vouchers.
- Use a nullable `office_id` on posting accounts to say which office may use the account (`NULL` = both).
- Not store debit/credit amounts or a currency.
- Keep transaction amounts, currencies and exchange rates in the voucher design.

**Open items:** final account numbering with management, the credit account for BD costs, and whether to keep it separate from the PKCL loan accounts.

**Next database-design steps:** Voucher Management (`acc_voucher_types`, `acc_vouchers`, `acc_voucher_lines`, `acc_voucher_sequences`, `acc_voucher_attachments`), then Journal Management (`acc_journals`, `acc_journal_lines`). Vouchers are the entry channel; journals are the immutable ledger that all reports read.
