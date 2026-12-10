# Office Management — Database Design

**System:** PFD Enorsia UK Ltd. Accounting System
**Module:** Accounting (foundation)
**Status:** Proposed database design (revised)
**Related tables:** `acc_accounts`, `acc_vouchers`, `acc_voucher_sequences`, `acc_journals`, `acc_journal_lines`

---

## 1. Business situation

| Fact | Value |
|---|---|
| Legal company | **One:** PFD Enorsia UK Ltd. |
| Operating places | **Two:** United Kingdom (UK) and Bangladesh (BD) |
| Bank and cash accounts | **UK only:** Lloyds Revenue Account and Lloyds Expense Account. BD has no bank or cash account in this system |
| BD expenses | Paid by **PKCL**. At month end or daily the BD cost list is provided and the UK accounting team enters it |
| Internal money movement | Only between Lloyds Revenue and Lloyds Expense (contra vouchers). No UK to BD or BD to UK transfers |
| Loans with PKCL | PKCL has an HBL Bank UK account. PFD Enorsia sometimes sends money there as a loan and sometimes receives money from there as a loan. **This is not an internal account**; PKCL is an outside party, and the HBL account is not part of this system |
| Base (reporting) currency | GBP |
| Working currencies | GBP (UK) and BDT (BD costs) |

Because there is only **one legal company**, the books are **one set**. UK and BD are *offices* (places where costs and income arise) inside the same company.

An office here means **"where did this transaction arise?"**, not "who holds the money". BD is an office because it has its own costs, not because it has accounts.

### How PKCL loans are recorded

The loan is a normal bank transaction on the Lloyds side with PKCL as the other party. Nothing is created for the HBL account.

| Event | Voucher | Office | Entry |
|---|---|---|---|
| PFD sends money to PKCL as a loan | BPV | UK | Debit: loan receivable from PKCL. Credit: Lloyds account |
| PFD receives money from PKCL as a loan | BRV | UK | Debit: Lloyds account. Credit: loan payable to PKCL |
| PFD repays or PKCL repays | BPV / BRV | UK | Reverse of the above against the same loan account |

The exact loan account(s) belong to the Chart of Accounts step. See also the BD cost credit account in section 10, which is also owed to PKCL and may need to be kept separate from loans.

## 2. Core design decision: office is a tag, not a separate set of books

| Approach | Verdict |
|---|---|
| **One Chart of Accounts, one set of vouchers and journals, `office_id` on each transaction** | **Recommended.** One calendar, one set of reports; consolidation means "all offices" |
| Separate database or schema per office | Not recommended. Consolidation becomes a data-merging job |
| Separate Chart of Accounts per office | Not recommended. The same account would exist twice |
| A `companies` table | Not needed now. Add `company_id` later only if a second legal entity appears |

Every voucher and journal belongs to exactly one office through `office_id`. Reports can run **per office** (UK, BD) or **consolidated**, in GBP.

## 3. Database overview

| Table | Responsibility | Needed now? |
|---|---|---|
| `acc_offices` | The two offices (UK, BD) and their settings | **Yes** |

No `acc_office_users` table: user access is handled by the existing role and permission system.

The office is otherwise stored as `office_id` on tables that already exist (section 6). **`acc_accounts` gets an optional `office_id`**: an account can belong to UK, to BD, or to both (`NULL`). The full account design is the next step (Chart of Accounts).

---

## 4. Table: `acc_offices`

| Column | Suggested data type | Example | Purpose |
|---|---|---|---|
| `id` | BIGINT UNSIGNED, PK | `1` | Primary key |
| `code` | INT UNSIGNED, UNIQUE | `10001` | Internal office code used in reports, filters and exports |
| `name` | VARCHAR(100) | `UK Office` | Display name |
| `country_code` | CHAR(2) | `GB` | ISO country code |
| `default_currency_code` | CHAR(3) | `GBP` | Currency pre-selected on new vouchers. A user can still choose GBP or BDT per voucher |
| `address` | TEXT, NULL | | Optional office address |
| `is_active` | BOOLEAN | `true` | `false` stops new vouchers for this office |
| `sort_order` | SMALLINT UNSIGNED | `1` | Display order in dropdowns |
| `created_at` | TIMESTAMP, NULL | | Creation time |
| `updated_at` | TIMESTAMP, NULL | | Last update time |

### Recommended SQL

```sql
CREATE TABLE acc_offices (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    country_code CHAR(2) NOT NULL,
    default_currency_code CHAR(3) NOT NULL,
    address TEXT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    CONSTRAINT uq_acc_offices_code UNIQUE (code),
    CONSTRAINT chk_acc_offices_currency CHECK (default_currency_code IN ('GBP', 'BDT'))
);
```

### Column explanations

**`code`:** A unique number for internal identification: `10001`, `10002`, and so on. Assign the next number when a new office is added. Do not change it once transactions exist.

**`default_currency_code`:** Only a *default*. The voucher's own `currency_code` is what counts. BD cost vouchers will normally be BDT; the UK office's are GBP.

**`is_active`:** Deactivating an office blocks new vouchers but keeps all history.

Timestamps such as `posted_at` are stored in UTC. There is no per-office timezone; voucher dates are the dates the user chooses.

### Seed data

| id | code | name | country_code | default_currency_code | is_active | sort_order |
|---:|---:|---|---|---|---|---:|
| 1 | 10001 | UK Office | GB | GBP | true | 1 |
| 2 | 10002 | Bangladesh Office | BD | BDT | true | 2 |

Seed these with a database seeder. A third location later is one new row (`10003`).

---

## 5. User access

There is no office-user table. Who may enter or view vouchers is controlled by the existing role and permission system. BD costs are entered by the UK accounting team, so the same users work in both offices.

---

## 6. Where `office_id` is used

| Table | Column | Meaning |
|---|---|---|
| `acc_accounts` | `office_id` (**nullable**) | The office the account belongs to. `NULL` = available to both offices |
| `acc_vouchers` | `office_id` (required) | The office the transaction arose in |
| `acc_voucher_sequences` | `office_id` | One number sequence per office, voucher type and financial year |
| `acc_journals` | `office_id` | Copied from the voucher at posting |
| `acc_journal_lines` | `office_id` | Copied from the journal; makes per-office reports fast |

### Account office (`acc_accounts.office_id`)

When an account is created in the Chart of Accounts, the user chooses where it is held:

| Value | Meaning | Example |
|---|---|---|
| UK office | Only UK vouchers can use this account | Lloyds Revenue Account, Lloyds Expense Account |
| BD office | Only BD vouchers can use this account | A BD-only expense account |
| `NULL` (both) | Both offices can use this account | Shared accounts such as payables, loans |

At voucher entry and again at posting, each line's account must have `office_id` equal to the voucher's `office_id`, or `NULL`. The account list on a voucher shows only accounts allowed for the selected office.

### Which office does each kind of voucher use?

| Transaction | Voucher | Office |
|---|---|---|
| UK bill paid from Lloyds (rent, electricity) | BPV | UK |
| UK receipts (sales, Amex/Worldpay settlements) | BRV | UK |
| Moving money between the two Lloyds accounts | CBBV | UK |
| Loan sent to or received from PKCL through Lloyds | BPV / BRV | UK |
| BD month-end costs from the list provided by others | JPV (or JAV) | **BD** |

Both Lloyds accounts are UK, so every cash, bank and contra voucher uses the UK office. Only the BD cost entry uses the BD office.

---

## 7. Data flow: BD month-end cost entry

```text
 End of month: BD cost list provided by others
          |
          v
 UK accounts user creates ONE Journal Payables voucher (JPV)
   office            = BD
   currency          = BDT        (the list is in BDT)
   rate to GBP       = month rate (stored on the voucher)
   debit lines       = one per expense account on the list
   credit line       = amount owed for the costs (account to be confirmed)
          |
          v
 submit -> approve -> POST (one transaction)
          |
          v
 voucher number JPV-2026-000x (BD sequence)
 acc_journals.office_id = BD, acc_journal_lines.office_id = BD
          |
          v
 Reports: BD costs by account and month; UK + BD consolidated in GBP
```

Why a **Journal** voucher: no cash or bank movement happens in PFD's accounts when BD costs are recorded. The costs were paid by PKCL, so the entry records the expense and what is owed in return.

### Example: BD month-end costs (illustrative amounts)

Rate: £1 = BDT 150, so `exchange_rate_to_gbp` = 0.0066666667.

| Line | Account | Debit (BDT) | Credit (BDT) | Debit (GBP) | Credit (GBP) |
|---:|---|---:|---:|---:|---:|
| 1 | Salaries Expense | 300,000 | 0 | 2,000 | 0 |
| 2 | Rent Expense | 60,000 | 0 | 400 | 0 |
| 3 | Utilities Expense | 15,000 | 0 | 100 | 0 |
| 4 | *Credit account, to be confirmed* | 0 | 375,000 | 0 | 2,500 |
| | **Total** | **375,000** | **375,000** | **2,500** | **2,500** |

The voucher has `office_id = 2` (BD), `currency_code = BDT`, number `JPV-2026-0001` (BD sequence).

### Example: moving money between the Lloyds accounts (UK)

A contra voucher (CBBV), office UK, £5,000 from Lloyds Expense to Lloyds Revenue:

| Account | Debit | Credit |
|---|---:|---:|
| Lloyds - Revenue Account | £5,000 | |
| Lloyds - Expense Account | | £5,000 |

### Example: loan sent to PKCL (UK)

A bank payment voucher (BPV), office UK, £10,000 sent from Lloyds Revenue to PKCL as a loan (loan account name to be confirmed):

| Account | Debit | Credit |
|---|---:|---:|
| Loan receivable - PKCL | £10,000 | |
| Lloyds - Revenue Account | | £10,000 |

---

## 8. Reporting by office

| Report | Filter | Notes |
|---|---|---|
| Trial Balance, P&L, General Ledger — UK | `office_id = 1` | In GBP |
| Same reports — BD | `office_id = 2` | Mostly expenses. In GBP; BDT amounts shown as an extra column when needed |
| Consolidated | no office filter | All offices together |
| Office comparison | group by `office_id` | UK and BD costs side by side |

Reports filter on the office of the **transaction** (`acc_journal_lines.office_id`), not the office of the account. Balance sheet items (bank balances, the credit account of BD costs, PKCL loans) are best read consolidated.

```sql
SELECT a.account_code, a.account_name,
       SUM(l.debit_base_amount)  AS debit_gbp,
       SUM(l.credit_base_amount) AS credit_gbp
FROM acc_journal_lines l
JOIN acc_accounts a ON a.id = l.account_id
WHERE l.office_id = :office_id
  AND l.journal_date BETWEEN :from AND :to
GROUP BY a.id, a.account_code, a.account_name;
```

Remove the `office_id` condition for the consolidated report.

---

## 9. Business rules and validation

1. Every voucher must have an active `office_id`.
2. A voucher belongs to exactly one office. Its journal and journal lines inherit the same `office_id`.
3. Cash, bank and contra vouchers use the UK office, because all cash and bank accounts are UK accounts.
4. An office with vouchers or journals must never be deleted. Deactivate it instead.
5. `acc_offices.code` is not changed once transactions exist.
6. `acc_accounts.office_id` is nullable. `NULL` means the account is available to both offices; a value restricts the account to that office.
7. A voucher line may only use an account whose `office_id` is `NULL` or equals the voucher's `office_id`. This is checked at entry and again at posting.
8. Changing an account's `office_id` is blocked once it has posted lines from an office the new value would exclude.
9. PKCL loans are recorded through Lloyds bank vouchers. No HBL account exists in the system.
10. Financial years, periods and the Chart of Accounts structure are company-wide: closing a period closes it for both offices.

## 10. Decisions to confirm

| Decision | Options | Recommendation |
|---|---|---|
| **Credit account for BD costs** | A payable to PKCL, or another account | Needs management's answer. It decides the account and whether the voucher is JPV. Also decide whether it is kept separate from PKCL loan accounts or netted with them. The office tables do not depend on it |
| **How the BD list is entered** | One voucher per month with one line per cost, or one voucher per cost | One voucher per month keeps numbering small and matches the monthly list |
| **Exchange rate for BD costs** | Month-end rate or rate on each cost date | One monthly rate per voucher is simplest |
| **Voucher numbers across offices** | (a) `JPV-2026-0001` per office; (b) add office code: `10002-JPV-2026-0001` | Under (a) the same number can exist in UK and BD, so reports must show an office column. Choose (b) for globally unique numbers, at the cost of a longer number |
| **Cash vouchers (CPV, CRV)** | Used only if the UK office handles physical cash | If there is no cash account, these types stay unused |

## 11. Final table list

| No. | Table | Purpose |
|---:|---|---|
| 1 | `acc_offices` | UK and BD offices and their settings |

**Required now: 1 table** (`acc_offices`), plus a nullable `office_id` column on `acc_accounts`. The accounting core is 11 tables: `acc_accounts`, 5 voucher tables, 2 journal tables, 2 calendar tables and `acc_offices`. `acc_exchange_rates` is still to be designed.

## 12. Next step

Chart of Accounts: add `office_id` (nullable) to `acc_accounts`, and decide the PKCL loan accounts and the credit account for BD costs.
