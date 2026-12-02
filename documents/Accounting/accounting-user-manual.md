# Accounting module — user manual

**For:** staff who record and review expenses (Bangladesh & UK offices).  
**Path in app:** Admin → **Accounting** (sidebar).

This guide explains **what each option means** and **which flow to use**, so you do not have to remember the technical design.

---

## 1. What this module does

The accounting module replaces the old expense spreadsheet. Every payment is **one row** with:

- **Office** that paid (Bangladesh or United Kingdom)
- **Line item** (category tree leaf — e.g. *Royal Mail*, *Electricity bill*)
- **Date** and **amount** in **BDT** or **GBP**
- Converted **GBP** and **BDT** using the **FX rate for that month**
- Extra fields depending on **transaction type** (opex, capex, deposit, etc.)

**One form** is used for almost everything. The **line item you pick** decides the rules (payment method, settlement, refunds, etc.).

---

## 2. Menu map

| Menu item | What you use it for |
|-----------|---------------------|
| **Office Management** | View/edit offices (company, UK, BD). Usually set up by admin only. |
| **Expense Categories** | Browse the category tree; see each line’s **transaction type** (opex, capex, …). |
| **Expenses** | Record payments, search, filters, totals. |
| **Fixed assets** | Assets created from **capex**; view depreciation schedule. |
| **FX Rates** | Enter **BDT per 1 GBP** for each month (required before saving BDT expenses). |

---

## 3. Words you will see everywhere

### Office

- **Bangladesh** and **United Kingdom** are the offices that own categories and expenses.
- Always pick **office first** on the expense form — it loads line items and payment methods.

### Line item (category)

- Only **leaf** items (no children) can be selected — not group names.
- Each leaf has a **transaction type** badge on the form (Operating Expense, Capex, Deposit, etc.).

### Expense date vs reporting month

- **Expense date** = when the payment happened (what you type).
- **Period month** = first day of the calendar month of that date — used for FX and reports (set automatically).

### Original amount / currency

- What you actually paid, in **BDT** or **GBP**.
- **Positive** = money going out (or fee recorded as positive).
- **Negative** = refund, credit, or reversal (see section 6).

### GBP and BDT columns

- **GBP** = amount ÷ FX rate (GBP rate is always 1).
- **BDT** = also calculated using the **month’s BDT rate**, even when you paid in GBP.
- If the BDT rate for that month is missing, **save is blocked** — finance must add it under **FX Rates**.

### Settlement (how money left the business)

| Value | Meaning | When to use |
|-------|---------|-------------|
| **Cash out** | Money left the bank/card/cash in the normal way | Rent, utilities, courier, bank transfer, most BD bills |
| **Netted from payout** | Fee or charge **deducted before** marketplace/processor sends you money — no separate bank payment for that fee | Amazon/Debenhams/eBay fees, marketplace commission lines (UK opex only) |

**Rule:** Only **operating expense (opex)** line items may use **Netted from payout**. Capex, deposit, tax, transfer, and advance are always **Cash out**.

### Transaction types (on the category)

| Type | Plain meaning | Counted in “operating” style reports? |
|------|----------------|--------------------------------------|
| **Opex** | Normal running cost | Yes (intended) |
| **Capex** | Asset purchase (equipment, IT) | No — capitalized to fixed assets when processed |
| **Deposit** | Security deposit / rent advance held with landlord | No (intended — not day-to-day expense) |
| **Tax** | VAT, income tax payments | No (intended) |
| **Transfer** | Money moved between your own offices/accounts | No — not an expense |
| **Advance** | Money paid to a person/supplier to be settled later | No (intended) |

On the **Expenses** list, **Total GBP** is everything in the filter. **Operating GBP** excludes **capitalized capex** and includes **system depreciation** lines. Finance may extend exclusions for deposit/tax/transfer/advance over time.

---

## 4. Recording an expense — step by step

1. **Accounting → Expenses → Record Expense** (or Edit from the list).
2. **Office** — Bangladesh or UK.
3. **Line item** — pick the correct leaf (type badge appears).
4. **Expense date** — payment date.
5. **Currency** and **Original amount** — what you paid.
6. **Settlement** — usually *Cash out*; for UK marketplace fees on opex, *Netted from payout* if the category allows it.
7. Fill any **extra fields** that appear for that type (PO, tax period, counterparty, transfer offices, netted payout details).
8. **Reference**, **payment method**, **notes**, **attachments** as needed.
9. **Save**.

**Tip:** UK office often uses GBP; Bangladesh often uses BDT. You may still record GBP payments under BD or BDT under UK if that is how the bill was paid.

---

## 5. Settlement: Cash out vs Netted from payout

### Cash out (default)

Use when:

- Bank transfer, card, cash, bKash, cheque, etc.
- All **Bangladesh** office bills.
- All **capex, deposit, tax, transfer, advance** entries.
- UK costs that actually left the bank (DPD, rent, subscriptions, etc.).

**Payment method** may be optional for opex; often **required** for capex, deposit, tax, and advance.

### Netted from payout (opex only)

Use when:

- The cost never appeared as a separate bank payment — it was **taken off** a marketplace settlement (Amazon, Debenhams, eBay, Etsy, Worldpay, etc.).

When you choose **Netted from payout**, extra fields appear:

| Field | What to enter |
|-------|----------------|
| **Marketplace / processor** | Amazon, Debenhams, eBay, … |
| **Settlement period** | Month of the payout statement |
| **Settlement reference** | Statement ID, remittance ref, or note that ties to the payout |

**Payment method** is not used for netted opex.

```mermaid
flowchart TD
  A[Pick line item] --> B{Transaction type opex?}
  B -- No --> C[Settlement = Cash out only]
  B -- Yes --> D{Did money leave bank separately?}
  D -- Yes --> E[Cash out + payment method]
  D -- No fee on payout --> F[Netted from payout + channel + period + ref]
```

---

## 6. Negative amounts and “Link to original expense”

### When to use a negative amount

| Situation | Example |
|-----------|---------|
| Refund from supplier | Credit note −289.18 |
| Deposit returned | Landlord returns security deposit |
| Opex reversal in same category | Correcting an overpayment |

Enter the amount as **negative** (e.g. `-500.00`).

### Link to original expense

Required for **negative** entries when type is **opex**, **deposit**, or **advance**:

1. Amount must be **less than zero**.
2. Open **Link to original expense** and choose the **positive** payment you are reversing.
3. Original must be **same transaction type** and **same office** (e.g. deposit refund → original deposit).

After save, the **expense detail** page shows **Linked payment** and, on the original, a **Recoveries** list.

**Partial refunds:** You may enter several negative rows against the same original; the system does not yet show “remaining deposit balance” on screen.

---

## 7. Transaction type cheat sheet

### Opex (operating expense)

**Examples:** electricity, courier, wages, subscriptions, ads (manual lines).

| Settlement | Allowed? |
|------------|----------|
| Cash out | Yes |
| Netted from payout | Yes (UK marketplace-style lines) |

| Field | Required? |
|-------|-----------|
| Payment method | Optional |
| Reference | Optional |
| Negative + link | Yes for refunds |

---

### Capex (capital expenditure)

**Examples:** IT equipment, office assets, vehicle purchase.

| Field | Required? |
|-------|-----------|
| Payment method | Yes |
| Reference | Yes |
| PO number | Shown (use if you have a PO) |
| Asset reference | Shown (tag / internal ref) |

**After payment — capitalize (fixed assets):**

1. Open the **expense detail** page.
2. Section **Capitalize asset** → name, useful life (months), depreciation start month.
3. System creates **Fixed asset** + monthly depreciation schedule.
4. That capex payment is **capitalized** — **cannot edit/delete** the expense like a normal row.
5. Each month, **depreciation** posts as a **system opex** line (not typed by hand).

See section 9 for depreciation posting.

---

### Deposit

**Examples:** rent security, rest house advance (categories under *Rent Security Advance*).

| Field | Required? |
|-------|-----------|
| Payment method | Yes |
| Reference | Yes (agreement / receipt number) |
| Counterparty | Optional but recommended (landlord name) |
| Settlement | Cash out only |

**Paying deposit:** positive amount.  
**Getting deposit back:** negative amount + link to original deposit payment.

---

### Advance (staff / supplier advance)

Same pattern as **deposit** for fields: payment method, reference, counterparty; cash out only.  
Refunds: negative amount + link to original advance.

---

### Tax

**Examples:** VAT, income tax.

| Field | Required? |
|-------|-----------|
| Tax period | **Required** (which tax month/year) |
| Payment method | Yes |
| Reference | Yes |

---

### Transfer (internal)

**Examples:** moving money between BD and UK accounts — **not** counted as expense.

| Field | Required? |
|-------|-----------|
| Transfer from / to office | Both required, must be different |
| Reference | Yes |
| Payment method | Hidden (not used) |
| Settlement | Fixed cash out |

---

## 8. FX rates (Bangladesh Taka)

**Who:** Finance / admin at start of month.

1. **Accounting → FX Rates**.
2. Choose year; enter **BDT per 1 GBP** for each month (e.g. `166.000000`).
3. Save.

Until the rate exists for the expense’s month:

- **BDT** expenses cannot be saved.
- **GBP** expenses still save; **BDT column** on reports still needs that month’s rate.

---

## 9. Fixed assets and depreciation

### When you need this

Only after a **capex** payment is **capitalized** (section 7).

### Fixed assets list

- **Accounting → Fixed assets**
- Filters: office, category (source capex line), status, search.
- **View** opens asset detail and depreciation schedule.

### Post depreciation (manual)

**Accounting → Fixed assets → Post depreciation**

- Choose **year/month** to post.
- System creates **system opex** rows for all **pending** schedule lines in that month.
- **BDT rate** must exist for that month.

### Automatic posting (server)

- Command runs on the **1st of each month** (early morning UK time) for the **previous** month.
- Log: `storage/logs/depreciation-post.log`
- Needs server cron running `php artisan schedule:run` every minute.

---

## 10. Expenses list — filters and totals

### Filters (drawer)

- Office → then **category tree** (groups include child line items)
- Year / month (reporting period)
- Currency, settlement
- Search (reference, notes, category name)

### Totals on the list

| Total | Meaning |
|-------|---------|
| **Total GBP (filtered)** | Sum of all matching rows (includes capitalized capex payments) |
| **Operating GBP (filtered)** | Excludes capitalized capex; includes posted **depreciation (system)** |

Use **Operating GBP** for month-on-month operating cost; use **Total GBP** when you need everything including asset payments.

### Actions

- **View** — detail, attachments, recoveries, capitalize (capex).
- **Edit** — not allowed for **capitalized capex** or **system depreciation**.
- **Delete** — same restrictions.

---

## 11. Expense categories

**Accounting → Expense Categories**

- Tree per office: groups → sub-groups → **line items**.
- Filter by office, **transaction type**, search, active/inactive.
- **Only admin** should add or rename categories; staff normally **pick existing leaves** on the expense form.

**System-fed** categories (e.g. auto depreciation) do not appear on manual entry — the system writes those rows.

---

## 12. Common scenarios (quick recipes)

| I need to… | Do this |
|------------|---------|
| Pay BD electricity bill | Office BD → Utilities → leaf → BDT amount → Cash out → Save (FX rate must exist) |
| Record UK Royal Mail invoice | Office UK → Courier leaf → GBP → Cash out → reference = invoice # |
| Record Debenhams commission taken from payout | Office UK → Commission leaf (opex) → Netted from payout → channel Debenhams → period + ref |
| Pay rent security deposit | Office → Rent Security Advance **leaf** (type Deposit) → positive → reference + payment method → counterparty |
| Landlord returns deposit | Same deposit leaf → **negative** amount → link original → reference |
| Buy laptop (capex) | Capex leaf → payment method + reference → PO/asset ref → Save → **Capitalize** on detail page |
| Pay VAT | Tax leaf → tax period → payment + reference |
| Move money UK → BD internal | Transfer leaf → from/to offices → reference (no payment method) |
| Fix wrong opex amount | Prefer new **negative** row + new positive row, or edit if allowed and not capitalized/system |

---

## 13. What the system blocks (error messages)

| Message / behaviour | Cause |
|---------------------|--------|
| No BDT rate for month | Add FX rate for that month |
| Select a leaf, not a group | You chose a category group, not a line item |
| Netted not allowed | Non-opex type, or you must use Cash out |
| Link original payment | Negative opex/deposit/advance without parent |
| Cannot edit capitalized / system | Capex already on asset register, or depreciation system row |
| This item is system-fed | Category filled automatically (do not type manually) |

---

## 14. Permissions (who can do what)

Your admin assigns permissions such as:

- View / create / edit / delete **expenses**
- **Capitalize** capex
- View **fixed assets**, **post depreciation**
- Manage **offices**, **categories**, **FX rates**

If a button is missing, ask admin to run permission sync and grant the right **Accounting** role.

---

## 15. One-page decision tree

```mermaid
flowchart TD
  Start[New payment] --> Office[Choose office]
  Office --> Item[Choose line item leaf]
  Item --> Type{Transaction type?}
  Type -->|Opex| O1{Bank payment or payout deduction?}
  O1 -->|Bank| O2[Cash out]
  O1 -->|Deduction| O3[Netted from payout + payout fields]
  Type -->|Capex| C1[Cash out + payment + ref → later Capitalize]
  Type -->|Deposit/Advance| D1[Cash out + payment + ref → refund = negative + link]
  Type -->|Tax| T1[Tax period + payment + ref]
  Type -->|Transfer| X1[From/to office + ref]
```

---

## 16. Related technical docs (for IT)

- `enoxsuite-expense-module.md` — database design  
- `enoxsuite-expense-data-entry-flow.md` — product flow  
- `enoxsuite-expense-category-tree.md` — category list  

**This file** is the **user manual**; share it with BD and UK staff who enter data.

---

*Last updated to match the Enox ERP accounting module (offices, expenses, FX, capex/assets/depreciation).*