# Accounting System — Remaining Modules and Roadmap

**System:** PFD Enorsia UK Ltd. Accounting System
**Status:** Planning document (revised after the exchange rate design)
**Already designed:** `office_design.md`, `acc_accounts_schema.md`, `financial_year_period_design.md`, `exchange_rate_design.md`, `voucher_database_design.md`, `journal_database_design.md`

---

## 1. Where we are

| Layer | Tables | File | Status |
|---|---|---|---|
| Offices (UK, BD) | `acc_offices` | `office_design.md` | Designed |
| Chart of Accounts | `acc_accounts` (with nullable `office_id`) | `acc_accounts_schema.md` | Designed |
| Calendar | `acc_financial_years`, `acc_fiscal_periods` | `financial_year_period_design.md` | Designed |
| Exchange rates | `acc_exchange_rates` | `exchange_rate_design.md` | Designed |
| Vouchers (entry channel) | `acc_voucher_types`, `acc_vouchers`, `acc_voucher_lines`, `acc_voucher_sequences`, `acc_voucher_attachments` | `voucher_database_design.md` | Designed |
| Journals (immutable ledger) | `acc_journals`, `acc_journal_lines` | `journal_database_design.md` | Designed |
| VAT and customer/supplier fields | — | — | **Not decided.** Would add columns to the two line tables |
| Reports and closing service | Mostly queries | — | Not written |
| Fixed assets, bank reconciliation, audit log | — | — | Not designed |

The accounting core is **12 tables**. Users, roles and permissions come from your existing system.

### Resolved since the first plan

| Earlier question | Answer |
|---|---|
| Inter-office or intercompany transfers | None. Money moves only between the two Lloyds accounts (contra). PKCL loans go through Lloyds bank vouchers |
| Restrict accounts by office, needing a mapping table | Done with `acc_accounts.office_id` (`NULL` = both offices) |
| How BD expenses are recorded | Month-end Journal Payables voucher (JPV) in the BD office. The credit account is still to be confirmed |
| Office users table | Not needed; the existing role and permission system is used |
| Financial years and periods | Designed, with company-wide closing and one closing journal per office |
| Offices table | Designed, with internal codes `10001`, `10002` |
| Exchange rate table | Designed: one BDT to GBP rate per month, tied to the fiscal period |

---

## 2. Can coding start now?

Yes. Everything except the two line tables is settled, so these can be built now:

`acc_offices`, `acc_accounts`, `acc_financial_years`, `acc_fiscal_periods`, `acc_exchange_rates`, `acc_voucher_types`, `acc_journals`, `acc_vouchers`, `acc_voucher_sequences`, `acc_voucher_attachments`, with the seeders for offices, voucher types and the calendar.

**Wait for one answer before building `acc_voucher_lines` and `acc_journal_lines`:** will lines carry a VAT code and a customer/supplier reference? It is a yes or no, not a full design. The history entered manually (four years) will have no VAT code or party unless the columns exist from the start, and the journal lines cannot be edited afterwards. If the answer is "not now", build the lines as designed and add nullable columns later.

---

## 3. What is left to write

| # | Document | Contents | New tables | Priority |
|---:|---|---|---|---|
| 1 | VAT and party decision note, then `vat_design.md` / `party_design.md` if approved | Decide whether lines carry a VAT code and a customer/supplier reference | Possibly `acc_vat_codes`, `acc_parties`; new columns on both line tables | **High.** Needed before the line tables are built |
| 2 | `reporting_design.md` | General Ledger, Trial Balance, P&L, Balance Sheet, Cash Flow, per-office and consolidated, closing checklist | None, or one column for cash-flow classification | High |
| 3 | `setup_and_data_migration.md` | Seeders, loading the chart, opening balances, loading exchange rates and entering four years of history | None | High |
| 4 | `audit_and_permissions.md` | Permission names for the existing role system, audit log for settings changes (including rate corrections) | `acc_audit_logs` | Medium |
| 5 | `fixed_assets_design.md` | Asset register, depreciation rates, monthly depreciation journals | Asset tables | Medium |
| 6 | `bank_reconciliation_design.md` | Match the Lloyds statements to the ledger | `acc_bank_accounts`, statement lines | Medium |
| 7 | Budgets | Budget vs actual per account and period | Budget tables | Low. Only if management asks |

### Why this order

1. **VAT and parties first:** the only item that can still change the designed tables.
2. **Reports and setup next:** they exercise the whole voucher-to-journal flow and show any design gap early.
3. **Audit, assets, bank reconciliation:** independent of each other and can be added after the core works.

---

## 4. Notes for each document

### 4.1 VAT and customers/suppliers

**VAT (high impact):**

- UK VAT needs a VAT code on lines (standard, reduced, zero, exempt, outside scope) and a VAT return report.
- Rates should live in a table with effective dates, not in code.
- Decide whether VAT is tracked per line from the start, which VAT scheme is used, and the return frequency. Management says VAT months run October to September; confirm how that relates to the VAT return periods, which usually differ from the financial year.
- Sales settlement vouchers (Amex, Worldpay) show gross sales, so the VAT inside them must be separated. A later EnoX import may supply VAT per order.

**Customers and suppliers (parties):**

- A receivable or payable account cannot show who owes or is owed.
- Assessment (please confirm): online sales settle through Worldpay and Amex, so individual customer balances are probably not needed. Suppliers, and PKCL as a party, are the more likely need.
- If parties are tracked, add a nullable `party_id` to voucher lines and journal lines. If not, leave it out and revisit only if B2B sales start.

### 4.2 Reports and closing (no new tables, mostly)

| Report | Notes |
|---|---|
| General Ledger | Query on `acc_journal_lines`. Opening balance = all lines before the start date, so income and expense accounts start at zero in a new year because of the closing journals. Filters: office, date, voucher type, currency |
| Trial Balance | In GBP, per office or consolidated. It balances for each office because every journal balances on its own |
| Profit & Loss | Income and expense accounts; **exclude** `year_end_close` journals |
| Balance Sheet | Best read consolidated (BD has no money accounts). Include current-year profit until the year is closed |
| Cash Flow | Direct method from the two Lloyds accounts, grouped by counter-account. Exclude contra transfers between the Lloyds accounts. PKCL loans are financing. BD costs paid by PKCL are non-cash |

Reports read the stored GBP amounts; they never read `acc_exchange_rates`.

**Cash-flow classification:** try deriving the category from account type and chart group first. Add a `cash_flow_category` column to `acc_accounts` only if that is not enough.

**Closing service (already specified in the calendar design):** monthly close checklist (no draft, submitted or approved vouchers for any office, BD month-end voucher posted, Trial Balance balances) and the year-end close with one closing journal per office. What remains is writing it as a service with its permission checks.

### 4.3 Setup and data migration

- Seeders: offices, voucher types (cash-related types inactive until a cash account exists), the chart of accounts from management's final chart, financial years and periods.
- Exchange rates for every historical period that has BD costs, loaded before those vouchers are entered.
- Opening balances: one Journal Adjustment voucher set for the first year of history only.
- Four years of manual entry: create the years first, enter in date order, close each year after balance checks, lock old years when management agrees.
- Management's chart numbering must be final before seeding real accounts.

### 4.4 Audit and permissions

- The existing role and permission system is used. This document only lists the permission names, for example: create, submit, approve, post and reverse voucher; close and reopen period; close and reopen year; manage accounts; manage exchange rates; view reports.
- `acc_audit_logs` records changes to settings that vouchers and journals do not cover: accounts, offices, exchange rates, period and year close/reopen.

### 4.5 Fixed assets, bank reconciliation, budgets

- **Fixed assets:** asset register, depreciation rate per asset type, a monthly run that posts journals with `source_type = 'depreciation'` through the existing posting service.
- **Bank reconciliation:** a bank-account table linked to `acc_accounts` (as noted in the COA design) and imported statement lines for the two Lloyds accounts, matched to journal lines.
- **Budgets:** optional; build only if asked.

---

## 5. Open decisions for management

| # | Decision | Impact |
|---:|---|---|
| 1 | Voucher-number year label (start or end year) | Number format and sequences |
| 2 | Office code in voucher numbers | UK and BD can otherwise issue the same number |
| 3 | Account code ranges (Assets 100, Liabilities 500 in the draft) | COA seeding |
| 4 | Credit account for BD month-end costs, and whether it is separate from PKCL loan accounts | COA and the BD voucher |
| 5 | Is the PKCL payable settled in BDT or GBP (default: GBP, no gain/loss entries); are BDT balances revalued | Exchange Gain/Loss account and policy |
| 6 | Exchange rate: month-end or average, who approves, whether posting needs an approved table rate | Use of `acc_exchange_rates` |
| 7 | Is VAT tracked per line from the start, and which VAT scheme | Line table design |
| 8 | Are customers and suppliers tracked individually | Line table design |
| 9 | Cash flow method (direct recommended) | Reporting, possibly one COA column |
| 10 | Approval workflow (full or direct posting) | Voucher statuses and permissions |
| 11 | Who can close and reopen periods and years | Permissions and audit |
| 12 | Cash accounts: will the UK office ever hold physical cash | Whether cash voucher types are activated |
| 13 | Re-closing a year after it is reopened | Unique rule on year-end closing journals |

---

## 6. Build order for the code

Create tables in this order, because of the foreign keys:

1. `acc_offices`
2. `acc_accounts`
3. `acc_financial_years`, `acc_fiscal_periods`
4. `acc_exchange_rates`
5. `acc_voucher_types`
6. `acc_journals`
7. `acc_vouchers` (its `journal_id` points to journals), `acc_voucher_sequences`, `acc_voucher_attachments`
8. `acc_voucher_lines`, `acc_journal_lines` (after the VAT and party answer)
9. Any VAT, party and later tables

Then the posting service, the year and period close service, and the reports.

---

## 7. Tables: designed and still to design

| Area | Tables so far | To be designed |
|---|---|---|
| Offices | 1 | None |
| Chart of Accounts | 1 | Possibly `cash_flow_category`; an Exchange Gain/Loss account if option B is chosen |
| Calendar | 2 | None |
| Exchange rates | 1 | None |
| Vouchers | 5 | VAT code and party fields, if chosen |
| Journals | 2 | VAT code and party fields, if chosen |
| Reporting and closing | 0 | Queries and services |
| Compliance and assets | 0 | VAT codes, parties, fixed assets, bank reconciliation, audit log |
