# EnoxSuite Expense Module: Data Entry Flow (manual input, not Excel import)

Companion to `enoxsuite-expense-module.md` (data model, import, reports). This file covers how people type expenses into the system day to day.
Field names below follow that document (`category_id` = the item row, `original_amount`, `vendor`, ...). PFD Enorsia UK Ltd is the single company with two offices (BD and UK), so the form asks for an **office**, not a company. The office comes from the item. PKCL and similar companies are vendors.

## 1. Core idea: one form for everything

Every line in the Excel has the same shape: **office, item, date, amount, currency, note**. A category never needs different fields, only different **defaults**. So:

- **One entry form** for all expense types.
- **One monthly grid** (looks like the Excel) that opens the same form in a small popup.
- Everything saves through the single `ExpenseService::record()` method, so FX and validation exist in one place.

## 2. Screens

| Screen | Purpose | Who uses it |
|---|---|---|
| **Add expense** (form) | Enter one payment | BD and UK staff |
| **Monthly grid** | Excel-style view: items down, months across, click a cell to add or see payments | Accounts team |
| **Recurring confirm** | One click to confirm this month's fixed costs (WGSN, Verisure, rent, internet...) | Accounts team |
| **Expense list** | Search, filter, edit, delete, attachments | Everyone with access |
| **FX rates** | Set the monthly BDT rate | Finance / admin |

Build order: form, list, FX rates, recurring confirm, then the grid.

## 3. The form

| # | Field | Type | Default / behaviour |
|---|---|---|---|
| 1 | **Office** | dropdown (BD, UK) | Remembered from the user's last entry. Sets default currency (BD = BDT, UK = GBP) and filters categories |
| 2 | **Category** | dropdown | Filtered by office (BD has 9 categories, UK has 20) |
| 3 | **Item** | dropdown | Filtered by category, e.g. Courier Charges > Royal Mail |
| 4 | **Date** | date | Today. Drives `expense_date` and `period_month` |
| 5 | **Amount** | number | Negative allowed (see section 7) |
| 6 | **Currency** | dropdown | BD office = BDT, UK office = GBP. Changeable (UK items are sometimes paid in BDT) |
| 7 | **GBP preview** (read-only) | computed | Shows `amount / rate = GBP` live, plus the rate used |
| 8 | **Paid to / vendor** | text with suggestions | Item's default vendor, if any. Companies we pay for services (e.g. PKCL) go here |
| 9 | **Reference** | text | Invoice or voucher number |
| 10 | **Payment method** | dropdown | Bank, card, cash, bKash... (optional) |
| 11 | **Settlement** | dropdown | Pre-filled from the item (cash out or netted from payout). Collapsed under "Advanced" because most users never change it |
| 12 | **Notes** | text | Free text. Car plate numbers, person names for labour bills, etc. go here |
| 13 | **Attachments** | file | Optional invoice or receipt |

Buttons: **Save**, **Save & add another** (keeps office, category, date), **Cancel**.

## 4. What the category/item decides (defaults, not a different UI)

| Excel pattern | How the form handles it |
|---|---|
| BD items (rent, electricity, gas, food, repairs) | Office = BD, currency BDT, rate looked up for the month |
| UK items (WGSN, Klaviyo, Verisure, DPD, DHL) | Office = UK, currency GBP |
| **Recurring** (WGSN 712.44, Verisure 80.81, Worldpay, internet) | Appear on the Recurring confirm screen with amounts pre-filled |
| **Netted from payout** (Debenhams commission, Klarna, PayPal fee, Amazon net exps, marketplace ads) | `settlement` pre-filled to `netted_from_payout`, user doesn't touch it |
| **System-fed** (Google Ads, Meta Ads, already in EnoxSuite) | Item is hidden or read-only in the form, so nobody types them twice |
| **Capex** (ASSETS, IT Equipment, Office Equipment) | Item `type = capex`. Same form. It's excluded from opex reports automatically |
| **Deposit** (Rent Security Advance) | Item `type = deposit`. Same form |
| **Tax** (Income Tax, VAT) | Item `type = tax` |
| **Transfer** (Lloyds "Amount Transferred from Business Account") | Item `type = transfer`. Same form, not counted as expense |
| **Advance** (Mr. Nadeem Khan, deductable) | Item `type = advance` |
| Car-related items (`Car #: 42-8595`) | No special form. Plate and driver go in Notes. If per-car reports are needed later, add one optional `tag` column |
| Person-named labour lines (Mr. Umair Syed, Mr. Fayyaz) | The name is the "Paid to" value |

### BD to UK shipments: which office carries the cost?

- **The goods themselves are not an expense here.** Garments made in BD and sent to the UK warehouse are stock, tracked in Enox (production, PO, FOB price). Do not enter them in this module.
- **Shipping/courier cost: book it in the office that paid the bill**, in the currency it was paid in. This is how the sheet already works (FEDEX air shipments and "PFD -BD Docs" are in the UK block, in GBP). If BD paid the freight in BDT, enter it under the BD office (BD Misc > Courier Charges) in BDT.
- Never enter the same shipment in both offices.
- If you later want the true landed cost per product, add a report that spreads inbound freight over the shipped goods. That is a reporting step, not a different way of entering data. Tip: put the shipment or PO number in **Reference** so the link exists.
- Payments to vendors such as PKCL are normal expenses with PKCL in "Paid to".

## 5. Data flow

```mermaid
flowchart TD
  U[User opens form or grid cell] --> C[Pick office, category, item]
  C --> D[Defaults loaded from item:<br/>currency, vendor, settlement, type]
  D --> A[Enter date, amount, notes]
  A --> P[Live GBP preview<br/>calls fx lookup for the month]
  P --> V{Validation}
  V -- fail --> E[Show error, stay on form]
  V -- ok --> S[ExpenseService::record]
  S --> X[(expenses)]
  S --> F[(attachments)]
  X --> G[Grid / list / reports update]
```

## 6. Validation rules

| Rule | Behaviour |
|---|---|
| Office, item, date, amount, currency are required | Block save |
| Item must belong to the chosen office | Block save |
| **No FX rate for that currency and month** | Block save with the message "No BDT rate for 2026-09. Ask finance to set it", plus a link to the FX screen (for finance users). Never guess a rate |
| Amount = 0 | Block save. The Excel is full of zeros, but zeros are not data |
| Possible duplicate: same office, item, date, amount and reference already exists | Warn and ask to confirm |
| Date in the future beyond the current month | Warn |
| Date in an old month already reported | Warn (hard lock per month is a later feature, see section 10) |
| System-fed item | Block with "This item is filled automatically from EnoxSuite" |

## 7. Cases taken straight from the Excel

| Excel cell | What the user does in the system |
|---|---|
| BD Electricity Jul 26: `=69930/C$202`, rate 166 | BD office > Utilities > Electricity bill, amount 69930, currency BDT. Preview shows 421.27 GBP |
| BD Conveyance Jul 26: `=(15542+519)/C$202` | Two entries (15,542 and 519), or one entry of 16,061 if no detail is needed. The grid sums either way |
| UK Royal Mail Aug 26: `=(2106.41+1342.99+2195.56+894.06+378.95)` | Five separate entries on their real dates, all GBP. This is the main improvement over the sheet. Use **Save & add another** |
| UK Debenhams commission Aug 26: `9041.72` | UK > Fee & Subscription > Commission on Sales. Settlement is pre-set to "netted from payout" |
| UK paid in BDT, e.g. `=(156.26*166)/C$202` | UK office, currency BDT, amount in BDT. The GBP preview converts it |
| Credit/refund inside a cell: `...+41.71-289.18` | Enter -289.18 as its own entry with a note ("refund from X"). Negative amounts are allowed |
| `=((0)*167)/D$202` placeholders | Not entered. A missing row simply means zero for that month |

## 8. API (what the form posts)

```
POST   /api/expenses
GET    /api/expenses?office=&category=&item=&month=&q=
PUT    /api/expenses/{id}
DELETE /api/expenses/{id}                  (soft delete)
GET    /api/expenses/fx-preview?currency=BDT&date=2026-07-31&amount=69930
GET    /api/expense-categories?office=BD&parent_id=3   (feeds the dropdowns + defaults)
POST   /api/expenses/recurring/confirm     (body: month, list of item ids)
```

Create request:

```json
{
  "category_id": 41,
  "expense_date": "2026-07-31",
  "original_amount": 69930,
  "currency": "BDT",
  "vendor": "DESCO",
  "reference": "DESCO-0726",
  "payment_method": "bank",
  "notes": "July bill"
}
```

Response:

```json
{
  "id": 1873,
  "period_month": "2026-07-01",
  "fx_rate": 166,
  "amount_gbp": 421.2651,
  "settlement": "cash_out",
  "source": "manual"
}
```

The controller only validates the request and calls `ExpenseService::record()`. The service picks the FX rate, calculates `amount_gbp` and fills the item defaults.

## 9. Example daily flows

**BD admin enters office bills (30 seconds each)**
1. Opens Add expense. Office is already BD.
2. Utilities > Electricity bill, enters amount in BDT and saves.
3. Presses Save & add another, chooses Gas, enters the amount and saves.

**UK accounts team, end of month**
1. Opens Recurring confirm for the month: WGSN, Verisure, Worldpay, internet, Klaviyo show with last month's amounts.
2. Adjusts any that changed and clicks Confirm. These create normal expense rows.
3. Opens Add expense for the variable items (DPD, DHL, Royal Mail invoices, labour bills) and uses Save & add another.

**Finance, start of the month**
1. Opens FX rates and enters the BDT rate for the new month. Until then, BDT entries for that month can't be saved.

## 10. Later (only if needed)

- **Month lock:** a "closed months" setting so old months can't be edited after reporting.
- **Approvals:** draft and approved states per expense.
- **Duplicate last month:** a button to copy last month's entries for an item as a starting point.
- **Mobile layout** for BD staff entering from a phone.
- **Per-car or per-project `tag`** if cost reports by car or project are needed.

## 11. Trade-offs

- **One generic form** means a bit more typing for very repetitive items. Recurring confirm and Save & add another cover most of that.
- **Blocking on a missing FX rate** stops BD entry until finance sets the rate. This is intentional, because a guessed rate would silently change your GBP totals later.
- **Entering real payments instead of one monthly number** takes more rows than the Excel, but it gives vendor, date and invoice history that the sheet can't.
