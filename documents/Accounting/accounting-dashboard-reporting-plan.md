# Accounting dashboard & reporting plan

**Audience:** Business owner, finance lead, operations  
**Status:** Plan (not implemented) — builds on current transactional accounting module  
**Last updated:** December 2026  

---

## 1. Purpose

We already capture **all core payment types** (opex, capex, deposit, tax, transfer, advance), **FX**, **netted marketplace deductions**, **capex → assets → depreciation**, and **refunds via negative + link**.

This document defines:

1. What a **business owner** should see on an **accounting dashboard** (with filters).  
2. Which **CSV/Excel downloads** are enough to support decisions without exporting “everything” every time.  
3. A practical **delivery order** for engineering.

**Principle:** The dashboard answers “How are we doing this month?” in under two minutes. Exports answer “Prove it / model it in Excel” when needed.

---

## 2. Decisions the owner cares about

| Question | Data we already have | Dashboard (later) | Export (later) |
|----------|----------------------|-------------------|----------------|
| What did we **spend to run** the business? | Opex (+ system depreciation); exclude capex payment, transfer, deposit, advance, tax | Operating GBP trend, vs prior month | Operating P&L summary |
| Are we **over-spending** in a category? | Category tree, `amount_gbp`, `period_month` | Top categories chart, drill filter | Expense detail (opex filter) |
| **BD vs UK** split? | `category.office`, transfer legs | Office toggle, side-by-side cards | Same exports with office column |
| **Cash vs netted** (marketplace)? | `settlement`, payout fields | Netted % of UK opex | Expense detail + settlement filter |
| **Money stuck** (deposits / advances)? | Positive rows − linked negatives | Open balance KPI + aging hint | Deposit/advance register |
| **Tax paid** for which period? | `tax_period`, type `tax` | Tax by tax-period month | Tax register |
| **Internal liquidity** moves? | `transfer_from/to` | Transfer volume BD↔UK | Transfer register |
| **Capex / balance sheet**? | Capitalized expenses, `acc_assets`, depreciation lines | Capex YTD, NBV total | Capex + asset + depreciation exports |
| **FX / BDT** exposure? | `fx_rate`, `amount_bdt`, monthly rates table | BDT equivalent card, missing-rate alert | FX rates + BDT column on ledger |

---

## 3. Metric definitions (align finance before build)

These must match what we **implement in code** (today `operatingPnl()` only excludes capitalized capex).

### 3.1 Recommended reporting buckets

| Metric | Include | Exclude |
|--------|---------|---------|
| **Total cash movements (GBP)** | All manual + system rows in filter | Soft-deleted only |
| **Operating P&L (GBP)** | `opex` + **system depreciation** | `capex` payments (capitalized or not), `deposit`, `advance`, `tax`, `transfer` |
| **Capex cash out (GBP)** | Positive `capex`, not capitalized + capitalized payments (optional split) | — |
| **Balance-sheet items (net)** | Deposits, advances: paid − recoveries linked | Transfers (gross in/out, net ~0 group-wide) |
| **Tax paid (GBP)** | Type `tax`, sum by `tax_period` | — |
| **Netted marketplace (GBP)** | Opex where `settlement = netted_from_payout` | — |

### 3.2 Time dimensions

| Field | Use for |
|-------|---------|
| `period_month` | **P&L / management reports** (FX month) |
| `expense_date` | Cash / bank timing |
| `tax_period` | Tax authority period |
| `payout_period` | Marketplace settlement month |

**Default dashboard filter:** `period_month` = selected month (or YTD = Jan→selected).

---

## 4. Accounting dashboard (proposed)

**Route (suggested):** `admin/accounting/dashboard`  
**Permissions:** `accounting.reports.dashboard` (new) or reuse `accounting.expenses.index`.

### 4.1 Global filters (sticky)

| Filter | Notes |
|--------|--------|
| **Period** | Presets: This month, Last month, YTD, Custom range (`period_month`) |
| **Office** | All \| Bangladesh \| United Kingdom |
| **Currency view** | GBP (default) \| BDT (uses stored `amount_bdt`) |
| **Compare** | Optional: prior period or same month last year |

Reuse patterns from **Expenses index** and **Assets index** (office, category tree, year/month).

### 4.2 Dashboard sections

#### A. Executive strip (4–6 KPI cards)

1. **Operating P&L (GBP)** — period total, Δ vs compare period.  
2. **Total recorded (GBP)** — all types (context for “everything in the system”).  
3. **Capex cash (GBP)** — capex payments in period (excl. or split capitalized).  
4. **Open deposits (GBP)** — sum outstanding (office filter).  
5. **Open advances (GBP)** — sum outstanding (office filter).  
6. **Tax paid (GBP)** — by `tax_period` falling in selected range.

**Alert chips (non-blocking):** missing FX for month; depreciation not posted for last closed month; large single expense vs threshold.

#### B. Trend chart

- **12-month Operating P&L** line (or bar), office split optional.  
- Second mini-series: **system depreciation** vs manual opex (stacked optional).

#### C. Composition

- **Top 10 categories** (opex only) — horizontal bar, % of operating.  
- **Transaction type mix** — donut: opex / capex / tax / transfer / deposit / advance (GBP, period).

#### D. Owner “watch list” tables (top 5 rows each, link to full list)

- Largest operating expenses this period.  
- Recent **capitalized** capex (link to asset).  
- Deposits/advances with **highest open balance**.  
- Transfers BD↔UK this period.

#### E. Assets snapshot

- **NBV total (GBP)** active assets.  
- **Depreciation posted** this period vs scheduled.  
- Link → Fixed assets index.

### 4.3 What we deliberately do *not* put on v1 dashboard

- Full general ledger / trial balance (no chart of accounts yet).  
- Budget vs actual (until budgets exist).  
- Bank reconciliation status.  
- Automatic pairing of transfer legs.

---

## 5. Export catalogue (CSV / Excel)

**Goal for the owner:** At month-end, **three files** are enough for most decisions. Finance may add **three more** for audit and balance-sheet items.

### 5.1 Owner “month-end pack” (3 files) — **recommended default**

Download from dashboard with **same filters** as on screen.

| # | File name (example) | Format | Who uses it | Purpose |
|---|---------------------|--------|-------------|---------|
| **1** | `operating-pnl-summary_YYYY-MM_office.xlsx` | Excel (1 sheet) | Owner | One row per month in range: Operating GBP/BDT, transaction count, Δ vs prior month; optional BD/UK columns |
| **2** | `expense-detail_opex_YYYY-MM.csv` | CSV | Owner / managers | All **operating** lines: category path, amounts, settlement, payment, reference — pivot in Excel |
| **3** | `exceptions-register_YYYY-MM.csv` | CSV | Owner | Combined **deposit, advance, tax, transfer** rows in period + computed **open balance** for deposit/advance |

**Decisions supported:** run-rate cost, where money went, what is still tied up or non-P&L.

### 5.2 Finance “full pack” (3 additional files)

| # | File name | Format | Purpose |
|---|-----------|--------|---------|
| **4** | `expense-ledger_all-types_YYYY-MM.csv` | CSV | **Complete ledger** — every column we store (see §6.1); all types; for audit |
| **5** | `capex-assets_YYYY-MM.csv` | CSV | Capex payments + capitalized flag + asset id/name/NBV/accumulated depreciation |
| **6** | `depreciation-schedule_YYYY-MM.csv` | CSV | Lines for period: pending/posted/skipped, expense id if posted, amounts GBP/BDT |

### 5.3 Reference / occasional (not monthly)

| File | When |
|------|------|
| `fx-rates_YYYY.csv` | Year-end or when checking BDT |
| `expense-categories_YYYY-MM-DD.csv` | After category tree changes |
| `open-deposits_advances_as-at_YYYY-MM-DD.csv` | Ad-hoc liquidity review |

### 5.4 How many downloads?

| Role | Routine | Ad-hoc |
|------|---------|--------|
| **Business owner** | **3** (pack §5.1) | +1 exceptions-as-of if needed |
| **Finance** | **6** (§5.1 + §5.2) | FX / category reference |

**Single “master” export:** We may offer **one** multi-sheet **Excel workbook** that contains sheets 1–6 (owner chooses sheets on download). That counts as **one download**, six tabs — preferred UX over six separate clicks.

---

## 6. Export specifications

### 6.1 Expense ledger columns (file 2 & 4)

Minimum columns for business use:

- `expense_id`, `expense_date`, `period_month`  
- `office_code`, `office_name`  
- `category_path`, `category_code`, `transaction_type`  
- `original_amount`, `currency`, `fx_rate`, `amount_gbp`, `amount_bdt`  
- `settlement`, `payment_method`, `reference`, `notes`  
- `tax_period`, `po_number`, `asset_reference`, `counterparty`  
- `transfer_from_office`, `transfer_to_office`  
- `payout_channel`, `payout_period`, `payout_reference`  
- `related_expense_id` (refund link)  
- `is_capitalized`, `acc_asset_id`, `source` (manual/system)  
- `created_at`, `created_by_email`  

**Filters (mirror index + dashboard):** office, category subtree, year/month on `period_month`, type multi-select, settlement, currency, `q` search, include/exclude system depreciation.

### 6.2 Operating P&L summary (file 1)

Rows: one per `period_month` in range.  
Columns: `operating_gbp`, `operating_bdt`, `depreciation_system_gbp`, `manual_opex_gbp`, `transaction_count`, `prior_period_operating_gbp`, `change_pct`.  
Optional second sheet: top 20 categories for latest month only.

### 6.3 Exceptions register (file 3)

One row per expense where `type ∈ {deposit, advance, tax, transfer}`.

Extra computed columns for deposit/advance:

- `paid_gbp` (sum of positive originals for “parent” rows)  
- `recovered_gbp` (sum of linked negatives)  
- `open_balance_gbp` (for parents only)  

Tax: group hint column `tax_period`.  
Transfer: `from_office`, `to_office`, no open balance.

### 6.4 Capex & assets (file 5)

Join `acc_expenses` (capex) → `acc_assets`.  
Columns: payment id, date, category, capitalized Y/N, asset id, name, capitalized amounts, useful life, depreciation start, nbv, accumulated, status.

### 6.5 Depreciation (file 6)

From `acc_asset_depreciation_lines` + asset name, office, source expense id, `period_month`, status, amounts.

---

## 7. UI entry points

| Location | Action |
|----------|--------|
| **Accounting dashboard** | Filters + KPIs + “Download month-end pack” (workbook or 3 CSVs) |
| **Expenses index** | “Export with current filters” → ledger CSV |
| **Assets index** | “Export assets” / “Export depreciation for period” |
| **Future registers** | Deposit/advance index pages → export as-at |

Follow **ecom-activity export** pattern if row counts are large: queue job, notify when ready (`UserExport`).

---

## 8. Implementation phases

### Phase R1 — Definitions + owner summary (foundation)

- Implement `operatingPnlScope()` (or query scope) per §3.1 — **single source of truth** for dashboard and exports.  
- `OperatingPnlSummary` service: aggregates by `period_month`, office, category type.  
- Export **file 1** (summary) + **file 2** (opex detail) with shared filter DTO.

### Phase R2 — Dashboard v1

- Route, layout, filters §4.1, KPI cards §4.2 A–C.  
- Wire compare period.  
- Missing FX + depreciation posting warnings.

### Phase R3 — Exceptions + full ledger

- Open balance queries for deposit/advance (parent expenses only).  
- Files **3** and **4**.  
- Optional combined Excel workbook.

### Phase R4 — Capex / depreciation exports + dashboard D/E

- Files **5**, **6**.  
- Asset NBV snapshot on dashboard.

### Phase R5 — Polish

- Permissions fine-tuning, scheduled month-end email with pack (optional).  
- Budget overlay (future).

---

## 9. Permissions (suggested)

| Ability | Typical role |
|---------|----------------|
| `accounting.dashboard.view` | Owner, finance |
| `accounting.exports.operating` | Owner, finance, ops lead |
| `accounting.exports.full_ledger` | Finance only |
| `accounting.exports.registers` | Finance |

---

## 10. Success criteria

- Owner can answer **“What was operating cost last month BD vs UK?”** from dashboard without opening expense list.  
- Month-end: **≤3 downloads** (or one workbook) replaces manual copy-paste from screens.  
- Finance can reconcile **deposits/advances open balance** from exceptions register.  
- **Operating GBP** on dashboard **matches** export file 1 for same filters (automated test).

---

## 11. Relationship to existing manual

See `accounting-user-manual.md` for how to **enter** data. This plan covers how to **read** it for decisions. When `operatingPnl()` is extended, update both documents.

---

## 12. Open questions (product)

1. **YTD** default fiscal year — calendar Jan–Dec or UK company year?  
2. Show **BDT** on owner dashboard by default or GBP only?  
3. **Transfer netting** on dashboard — show gross both directions or net per office pair?  
4. Include **soft-deleted** expenses in exports? (Recommend: finance-only toggle, default off.)  
5. Threshold for **“large expense”** alert on dashboard?

---

*End of plan.*