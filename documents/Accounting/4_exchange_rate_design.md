# Exchange Rates — Database Design

**System:** PFD Enorsia UK Ltd. Accounting System
**Module:** Accounting (foundation)
**Status:** Proposed database design
**Related tables:** `acc_fiscal_periods` (see `financial_year_period_design.md`), `acc_vouchers` and `acc_journals` (see `voucher_database_design.md` and `journal_database_design.md`)

---

## 1. Purpose

One small table, `acc_exchange_rates`, holds the **monthly BDT to GBP rate**. It is used to *suggest* the rate on a BDT voucher. The rate actually applied is always stored on the voucher (`exchange_rate_to_gbp`) and copied to the journal, so changing or correcting this table never changes posted history.

| Fact | Value |
|---|---|
| Base (reporting) currency | GBP |
| Working currencies | GBP and BDT |
| Voucher currency | Chosen per voucher |
| GBP vouchers | Rate is always `1`; nothing is stored here |
| BDT vouchers | Rate comes from this table, then is stored on the voucher |
| Where BDT is used | BD month-end cost vouchers (JPV), one voucher per month |
| Rate frequency | One rate per month |

Because BD costs arrive as one monthly list entered as one voucher, **one rate per month** is enough. The month is the fiscal period that already exists in the calendar.

---

## 2. Table: `acc_exchange_rates`

| Column | Suggested data type | Example | Purpose |
|---|---|---|---|
| `id` | BIGINT UNSIGNED, PK | `1` | Primary key |
| `currency_code` | CHAR(3) | `BDT` | The foreign currency. Only `BDT` for now. GBP is never stored |
| `fiscal_period_id` | BIGINT UNSIGNED, FK | `14` | References `acc_fiscal_periods.id`; the month the rate applies to |
| `rate_to_gbp` | DECIMAL(18,10) | `0.0066666667` | GBP per 1 unit of `currency_code`. Same direction as `acc_vouchers.exchange_rate_to_gbp` |
| `note` | VARCHAR(255), NULL | `Month-end rate, 30 Nov 2026` | Where the rate came from |
| `created_by` | BIGINT UNSIGNED, FK | `15` | User who entered the rate |
| `approved_by` | BIGINT UNSIGNED, FK, NULL | `8` | User who approved it. `NULL` until approved |
| `approved_at` | TIMESTAMP, NULL | | When it was approved |
| `created_at` | TIMESTAMP, NULL | | Record creation time |
| `updated_at` | TIMESTAMP, NULL | | Last update time |

### Recommended SQL

```sql
CREATE TABLE acc_exchange_rates (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    currency_code CHAR(3) NOT NULL,
    fiscal_period_id BIGINT UNSIGNED NOT NULL,
    rate_to_gbp DECIMAL(18,10) NOT NULL,
    note VARCHAR(255) NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    approved_by BIGINT UNSIGNED NULL,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    CONSTRAINT uq_acc_exchange_rates_period UNIQUE (currency_code, fiscal_period_id),
    CONSTRAINT fk_acc_exchange_rates_period
        FOREIGN KEY (fiscal_period_id) REFERENCES acc_fiscal_periods(id)
        ON DELETE RESTRICT,
    CONSTRAINT chk_acc_exchange_rates_currency CHECK (currency_code IN ('BDT')),
    CONSTRAINT chk_acc_exchange_rates_rate CHECK (rate_to_gbp > 0)
);
```

(Add foreign keys to the users table for `created_by` and `approved_by`.)

### Column explanations

**`currency_code`:** `BDT` only. GBP is the base currency and always has rate `1`, so it has no rows. A third currency later is one allowed value, plus the same change in the voucher and journal checks.

**`fiscal_period_id`:** Ties the rate to a calendar month. A BDT voucher already has a `fiscal_period_id` derived from its date, so finding its rate is one lookup. The 12 periods of every year are created with the financial year, including the historical years.

**`rate_to_gbp`:** GBP per 1 BDT, the same direction as the voucher column, so no conversion is needed when copying it. Example: £1 = BDT 150 is stored as `0.0066666667`.

**`approved_by` / `approved_at`:** Only an approved rate is suggested on vouchers. If management does not want a separate approver, the person who enters the rate can approve it in the same step.

### Example records

| id | currency_code | fiscal_period_id | Month | BDT per £1 | `rate_to_gbp` | approved |
|---:|---|---:|---|---:|---:|---|
| 1 | BDT | 13 | October 2026 | 150.20 | 0.0066577896 | yes |
| 2 | BDT | 14 | November 2026 | 150.00 | 0.0066666667 | yes |
| 3 | BDT | 15 | December 2026 | 151.00 | 0.0066225166 | no |

(Illustrative rates.)

---

## 3. How a voucher uses it

```text
 User creates a BDT voucher, voucher_date = 2026-11-30
          |
          v
 voucher.fiscal_period_id = 14 (November 2026)
          |
          v
 find acc_exchange_rates where currency_code = 'BDT'
                         and fiscal_period_id = 14
                         and approved
          |
     found |                     not found
          v                          v
 prefill exchange_rate_to_gbp   user enters a rate by hand
 on the voucher (0.0066666667)  (see rule 5)
          |
          v
 voucher stores the APPLIED rate; at posting it is copied to the journal
 Reports use the stored GBP amounts and never read this table
```

Reports and the Trial Balance use `debit_base_amount` and `credit_base_amount`, so they never depend on this table.

### Entering a rate

Users think in "BDT per £1" (for example 150.20). The screen takes that number and stores the reciprocal at full precision (`1 / 150.20`, 10 decimals). The voucher's rounding policy already absorbs the tiny difference from rounding the reciprocal.

### Example

November 2026 BD costs, BDT 375,000, rate `0.0066666667`: base amount = 375,000 × 0.0066666667 = £2,500.0000.

---

## 4. Currency gain or loss

BD costs are recorded in BDT and converted at the monthly rate, creating a payable (to PKCL, account to be confirmed). What happens when it is settled depends on the agreement with PKCL.

| Option | How it works | Extra work |
|---|---|---|
| **A. GBP value is fixed (recommended default)** | The payable is fixed at the GBP amount recorded at the monthly rate. It is settled in GBP for exactly that amount | None. No gain or loss entries |
| **B. Payable stays in BDT** | PFD settles the BDT amount, or its GBP equivalent at the settlement rate. The difference from the recorded GBP is a realised exchange gain or loss, posted on the settlement voucher | An Exchange Gain/Loss account in the Chart of Accounts. Month-end revaluation (unrealised gains and losses) is a further step and needs BDT balances per account, so leave it out of the first release |

The table design is the same for both options. Management must choose. Under option B the settlement voucher is a normal UK bank payment: the user enters the payable and the exchange difference lines, and the system generates the bank line.

---

## 5. Business rules and validation

1. One rate per currency and fiscal period.
2. `rate_to_gbp` must be greater than zero.
3. Only approved rates are suggested on vouchers.
4. A rate can be corrected at any time. Posted vouchers keep the rate they were saved with, so a correction affects only later vouchers. Changes are written to the audit log (see the remaining-modules plan).
5. A BDT voucher always stores a non-zero rate. If no approved rate exists for its period, the user may type one on a draft, but the screen shows a warning, and the voucher cannot be **posted** until a rate is present. Whether to block posting until an approved table rate exists is an open decision.
6. If the typed rate differs from the approved table rate, show a warning on the draft. The voucher keeps the typed rate.
7. GBP vouchers never use this table.
8. Rates for the historical periods (the four years entered manually) must be loaded before BD vouchers for those periods are entered.
9. A rate row is never deleted once a voucher in that period has used a rate for that currency. Correct it instead.

## 6. Fields deliberately excluded

| Field | Where it belongs | Reason |
|---|---|---|
| Rate used on a voucher | `acc_vouchers.exchange_rate_to_gbp` | The applied rate must never change after the fact |
| GBP amounts | Voucher and journal lines | Frozen at entry and posting |
| GBP to GBP rate | Nowhere | Always `1` |
| Rate date range or daily rates | Not needed | One rate per month |
| Average vs month-end flag | `note` | One rate per month; the type is a management choice, not a data field |
| Per-office rates | Not needed | The rate depends on the currency and month, not on the office |

## 7. Open decisions to confirm

| Decision | Current assumption |
|---|---|
| Month-end rate or monthly average | Management chooses; the table holds whichever is used, described in `note` |
| Source of the rate and who approves | Entered by the account manager; approver to be decided |
| Block posting without an approved table rate | Warn only; require some rate |
| PKCL payable settled in GBP (option A) or BDT (option B) | Option A until management says otherwise |
| Revalue the BDT payable at month end | No, not in the first release |

## 8. Final table list

| No. | Table | Purpose |
|---:|---|---|
| 1 | `acc_exchange_rates` | Monthly BDT to GBP rates |

**Total: 1 table.** The accounting core is now 12 tables: `acc_offices`, `acc_accounts`, 2 calendar tables, `acc_exchange_rates`, 5 voucher tables and 2 journal tables.

Follow-up wording in the earlier files: the notes saying `acc_exchange_rates` is "still to be designed" (office, voucher and journal designs) can now point to this file.
