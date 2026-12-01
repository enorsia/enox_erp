# EnoxSuite Expense Module: Category Tree

Built from `01_Expense-2026-GBP-All-Sheets_Update.xlsx` by reading both master sheets (`Expenses 25-26`, `Expenses 26-27`), both Summary tabs and all 30 detail tabs.
Use this as the seed for `expense_categories` (see `enoxsuite-expense-module.md`). Names are kept exactly as written in the sheet (typos included) so the importer can match them. Typos can be fixed at seed time with a name map.

## 1. Summary

| | BD office | UK office |
|---|---|---|
| Categories | 9 | 19 in the master sheet (20 in the Summary tab, because "Digital Marketing" is split into All Ads and All Others) |
| Line items (leaf nodes) | 54 | 89 |
| Levels | Office > Category > Item | Office > Category > (optional sub-group) > Item |

- `Expenses 26-27` has every item from `Expenses 25-26`, plus 12 new items (tagged `new 26-27`). Nothing was removed.
- Only the **leaf** node gets expenses. In the DB the tree is `expense_categories` with `parent_id`, and `expenses.category_id` points at the leaf. The `office` column is set on every node.

## 2. Tag legend

| Tag | Meaning | Maps to |
|---|---|---|
| `capex` | Asset purchase | item `type = capex` |
| `deposit` | Rent security / advance | item `type = deposit` |
| `tax` | Income tax, VAT | item `type = tax` |
| `transfer` | Money moved between own accounts | item `type = transfer` |
| `advance` | Staff advance, deductable | item `type = advance` |
| `netted` | Deducted from marketplace/payment payouts (from the sheet's "Bank Money Out" formula) | `default_settlement = netted_from_payout` |
| `netted?` | Appears in the 26-27 "Bank Money Out" formula but looks like a card/direct payment. Confirm with finance | |
| `system-fed` | Already in EnoxSuite (Google/Meta ad spend) | `is_system_fed = true`, hidden in the entry form |
| `rec?` | Looks like a fixed monthly cost (same or similar amount each month). Candidate for the recurring list. Confirm | `is_recurring` |
| `stock?` | May be stock/product cost (tracked in Enox) rather than an admin expense. Confirm | |
| `non-cash?` | Depreciation. Not a payment. Needs its own handling | |
| `dup?` | Possible duplicate of another line | |
| `new 26-27` | Not present in the 2025-26 sheet (so no 2025-26 data exists for it) | |

Everything without a type tag is `opex`.

## 3. BD office

- **BD**
  - **1 Rent**
    - 1.1 Office Building — `rec?`
  - **2 Utilities**
    - 2.1 Electricity bill
    - 2.2 Gas
    - 2.3 Generator feul
  - **3 Travel & Transport**
    - 3.1 Petrol & Gas Car #: 42-8595 (Mr. Tanvir)
    - 3.2 Petrol & Gas Car #: 45-8109
    - 3.3 Tour & Travelling
    - 3.4 Car Paper Renewal
    - 3.5 Conveyance Bill
    - 3.6 Vehicle Rent
  - **4 International Travel & Transport**
    - 4.1 Air travel
    - 4.2 Food & Stay
    - 4.3 Conveyance Bill
    - 4.4 Entertainment Exps.
  - **5 Brand Promotion & Marketing Expenses**
    - 5.1 Photography & Video Shoot
    - 5.2 Bank Commission Charges
    - 5.3 Sample Development Exps.
    - 5.4 Consultancy fee
    - 5.5 Promotion & Marketing Exps.
    - 5.6 Banners & Sign Boards
    - 5.7 Fabric Purchase — `stock?` `new 26-27`
  - **6 Communication Expenses**
    - 6.1 Internet Bill — `rec?`
  - **7 Repair & Maintenance**
    - 7.1 R&Maint. Car #: 42-8595 (Mr. Tanvir)
    - 7.2 R&Maint. Car #: 20-4750 #: 42-8109
    - 7.3 R&Maint. Generator
    - 7.4 Electrical/Equipment
    - 7.5 Furniture
    - 7.6 Office Equipment, Spare Parts & Tools
    - 7.7 Network Infrastructure/Security
    - 7.8 Labour Bill/ Carrying Charges
    - 7.9 Over time Office Staff/Eid Duty
    - 7.10 Interior Decoration/Paint Work
    - 7.11 Medical Expenses
  - **8 Misc. Expenses**
    - 8.1 Printing & Stationery
    - 8.2 Cleaning & Toileteries
    - 8.3 I.T Accessories
    - 8.4 I.T Services Expenses
    - 8.5 Licence, Registration & Renewals - General
    - 8.6 Work Permit Expenses (Foreigner)
    - 8.7 Income Tax Expenses — `tax`
    - 8.8 Electric Goods
    - 8.9 Courier Charges
    - 8.10 Gift Expenses
    - 8.11 Workshop, Training & Seminar Expenses
    - 8.12 Fee & Subscription
    - 8.13 Misc. & General Expenses Holiday Allowance
    - 8.14 Depriciation Expenses — `non-cash?`
  - **9 Food & Refreshment**
    - 9.1 Lunch/Iftaar Expenses
    - 9.2 Evening Nashta/Tiffin & Snacks
    - 9.3 Driver's food bill
    - 9.4 Entertainment Exps.
    - 9.5 Crockery & Cutlaries for office
    - 9.6 Others food bill
    - 9.7 Fooding Exps. Management Dining — `new 26-27`

## 4. UK office

- **UK**
  - **1 Photoshoot**
    - 1.1 Mohammad Ryhan Consultant
    - 1.2 Others
  - **2 WGSN**
    - 2.1 Annual Subscription fee GBP — `rec?`
  - **3 Digital Marketing**
    - **3.1 All Ads**
      - 3.1.1 Google Ads — `system-fed`
      - 3.1.2 Meta Ads — `system-fed`
      - 3.1.3 Amazon Ads UK — `netted`
      - 3.1.4 Amazon Ads EU — `netted`
      - 3.1.5 Debenhams Ads — `netted`
      - 3.1.6 TIK TOK Ads
      - 3.1.7 TEMU Ads — `netted`
      - 3.1.8 CMG (Print & Virtual Ads)
    - **3.2 All Others**
      - 3.2.1 Cloud flare US — `rec?`
      - 3.2.2 Web Hostgator.com
      - 3.2.3 CLAUDE AI Tools — `rec?` `dup?`
      - 3.2.4 FLORA AI Tools
      - 3.2.5 Collaborators
      - 3.2.6 Influencers Payments
      - 3.2.7 Shoptimised Exps.
      - 3.2.8 I-Sharify (Amz )
      - 3.2.9 AWIN
      - 3.2.10 REACH
      - 3.2.11 Re-Fashion
      - 3.2.12 Mr. Wasiq (Social Media)
      - 3.2.13 KLAVIYO INC. US (Tools) — `rec?` `netted?`
      - 3.2.14 SMS/Email Marketing
      - 3.2.15 PADDLE.NET Annual fee webhosting
      - 3.2.16 Mics. Software & Tools(GS1)
      - 3.2.17 Anthropic Claude — `rec?` `dup?` `new 26-27`
      - 3.2.18 Curser AI Powered — `rec?` `new 26-27`
  - **4 Rent Security Advance**
    - 4.1 Rent 1,250/- Adv. 1,000/- in GBP Rest House — `deposit`
    - 4.2 1 month Rent GBP 5,875/- 3 month Adv Rent @ GBP8,250 per month (24,750/- Increased 27,225/-) VAT Incl. — `deposit`
  - **5 Fee & Subscription**
    - **5.1 Amazon Business Account**
      - 5.1.1 Net Exps, (Com. Fee & others) UK — `netted`
      - 5.1.2 Net Exps, (Com. Fee & others) EU — `netted`
    - **5.2 Debenhams Account (as in sheet: also holds the items below it)**
      - 5.2.1 Commission on Sales — `netted`
      - 5.2.2 Refund Charges, Monthly fee — `netted`
      - 5.2.3 TEMU — `netted`
      - 5.2.4 SPARTOO — `netted`
      - 5.2.5 KLARNA Charges — `netted`
      - 5.2.6 Paypal Fee Exps. — `netted`
      - 5.2.7 The BEANS Group (STUDENT BEANS)
      - 5.2.8 Financial Services (PRIMERA ACCOUNTANT)
      - 5.2.9 Worldpay Subscription & monthly fee — `rec?`
      - 5.2.10 (LCCI) LONDON CHAMBER OF COMMERCE FEE
  - **6 ASSETS**
    - 6.1 Furniture & Fixtures — `capex`
  - **7 I T Equipment**
    - 7.1 Black/White PRINTER+Padestal Fan — `capex`
    - 7.2 Cell Phone — `capex` `new 26-27`
  - **8 Office Equipment**
    - 8.1 Fan, Iron, Iron Stand, Micro Wave, Fridge (Rest House) — `capex`
    - 8.2 Photo Shoot Equipments — `capex`
  - **9 Mics. Equipments & Other Exps.**
    - 9.1 VERISURE Security Monthly Installment — `rec?`
    - 9.2 ABDUTE FIRE PROTECTION
    - 9.3 BEAVER HOUSE Service
  - **10 Electricity Bill**
    - 10.1 SOFA BESPOKE LTD.
    - 10.2 Electric Repair & Maint.
    - 10.3 Apartment 7-School road — `new 26-27`
  - **11 Travel & Transport**
    - 11.1 Local Travel
    - 11.2 Enorsia Uber Service
    - 11.3 Food/Lodging/Travel etc. (Aftab/Tanvir)
    - 11.4 Air ticket (Aftab)
  - **12 Food Supplies**
    - 12.1 Grocery n Food Supplies (Tesco)
    - 12.2 Misc. OFFICE/REST HOUSE items
  - **13 Labour Charges**
    - 13.1 Janitorial Services
    - 13.2 Carriage Exps. For Stock / Scrap
    - 13.3 Mr. Nadeem Khan (Advance) Deductable — `advance`
    - 13.4 Loading/Unloading n Warehouse Labour tasks
    - 13.5 Mr. Umair Syed — `new 26-27`
    - 13.6 Mr. Fayyaz — `new 26-27`
  - **14 Misc. Expenses**
    - 14.1 Misc. items Printer Cartage
    - 14.2 Stationery Items
    - 14.3 Income Tax 2024 — `tax`
    - 14.4 VAT — `tax`
    - 14.5 Samples Purchased from UK — `stock?` `new 26-27`
  - **15 Insurance (UMBRELLA)**
    - 15.1 Annual Payment
  - **16 Bank Charges**
    - 16.1 Merchandise A/c
    - 16.2 Business Account
    - 16.3 World Pay Service Charges — `rec?`
    - 16.4 American Express Card — `new 26-27`
  - **17 Communication Expenses**
    - 17.1 Tele & Internet Expenses — `rec?`
    - 17.2 T.V License Fee
    - 17.3 Paypal Telcom Exps.
    - 17.4 3 Mobile SIMs (CEO, MD Sir & Pasha Sir) — `rec?`
    - 17.5 Delivery, Postcode API (4100 Look Ups)
  - **18 Courier Charges**
    - 18.1 DPD Invoice
    - 18.2 FEDEX Charges Air ships
    - 18.3 DHL Parcel Service
    - 18.4 Brooklyn (NEXTEX LTD)
    - 18.5 PFD -BD Docs
    - 18.6 Royal Mail — `new 26-27`
    - 18.7 Customer's Return Shipping — `new 26-27`
  - **19 Lloyds Bank (Merchant Account)**
    - 19.1 Amount Transferred from Business Account — `transfer`

## 5. Things the tree shows that need a decision

1. **Same item name under different categories (BD).** "Conveyance Bill" (Travel & Transport and International Travel), "Entertainment Exps." (International Travel and Food & Refreshment). Items are unique only within their parent, and the importer matches by category + label, so this is fine. In the entry form always show the category next to the item.
2. **Category names reused as items (BD > Misc. Expenses).** "Courier Charges" and "Fee & Subscription" also exist as UK categories. Keep them for BD history, but tell the BD team which one to use.
3. **"Debenhams Account" is a heading that swallows unrelated items.** In the sheet, TEMU, SPARTOO, KLARNA, PayPal, Student Beans, Primera, Worldpay and LCCI all sit under it. See the proposed regrouping below.
4. **Digital Marketing is one category in the master sheet but two in the Summary.** The tree keeps it as one category with two sub-groups. Totals still match either way.
5. **"PKCL Expenses" is an empty heading under UK > Food Supplies** (rows 158-163 of 26-27 have no values). PKCL is a vendor, so it is not a node. If PKCL costs return, enter them under the right item with Vendor = PKCL.
6. **Person-named items** (Mr. Umair Syed, Mr. Fayyaz, Mr. Nadeem Khan, Mr. Wasiq, Mohammad Ryhan Consultant, Mr. Tanvir inside car lines). Better as generic items (e.g. "Contract labour", "Social media services", "Photoshoot consultant") with the person in the Vendor field. Exception: Nadeem Khan stays an `advance` item.
7. **Car numbers inside item names** (`Car #: 42-8595`, `45-8109`, `20-4750`). Consider one item "Petrol & Gas" and one "Car repair" with the plate in Notes, or add a `tag` column later for per-car reports.
8. **Very long names.** The two Rent Security Advance items hold rent notes inside the name. Use short names like "Rest House advance" and "Office rent advance (3 months)" and move the details into Notes.
9. **Possible duplicates.** "CLAUDE AI Tools" and "Anthropic Claude" (both UK Digital Marketing > All Others).
10. **Items that may not be admin expenses.** "Fabric Purchase" (BD), "Samples Purchased from UK" (UK) and "Sample Development Exps." (BD) look like product/sample costs. If Enox already tracks them in production/PO data, they could double count here.
11. **Depreciation** ("Depriciation Expenses", BD Misc) is non-cash. Decide whether to keep it here at all, or add a `depreciation` type excluded from bank-money-out.
12. **BD to UK shipping:** "PFD -BD Docs", FEDEX air shipments and the other courier lines are in UK > Courier Charges. The rule is: book it where it was paid (see the data entry flow doc).
13. **Typos to fix at seed time (optional):** Generator feul, Cleaning & Toileteries, Depriciation Expenses, Repair & Maintinance (heading in master sheet), Mics. Equipments, Curser AI Powered, Cloud flare, Brooklyn (NEXTEX LTD) spacing.

## 6. Proposed sub-groups for the two biggest UK categories (optional)

The sheet keeps these flat, so they are guesses from the names. Confirm before using. The importer still works, because it finds the item under the sheet's category.

**UK > Digital Marketing > All Others (18 items)**

- **Hosting & infrastructure**: Cloud flare US, Web Hostgator.com, PADDLE.NET Annual fee webhosting
- **AI & software tools**: CLAUDE AI Tools, Anthropic Claude, FLORA AI Tools, Curser AI Powered, Mics. Software & Tools(GS1), KLAVIYO INC. US (Tools), I-Sharify (Amz )
- **Affiliate, influencer & social**: AWIN, REACH, Collaborators, Influencers Payments, Re-Fashion, Mr. Wasiq (Social Media)
- **Other marketing services**: SMS/Email Marketing, Shoptimised Exps.

**UK > Fee & Subscription (12 items)**

- **Marketplace fees**: Net Exps UK, Net Exps EU (Amazon), Commission on Sales, Refund Charges, Monthly fee (Debenhams), TEMU, SPARTOO
- **Payment provider fees**: KLARNA Charges, Paypal Fee Exps., Worldpay Subscription & monthly fee
- **Memberships & professional services**: STUDENT BEANS, PRIMERA ACCOUNTANT, LCCI

BD > Repair & Maintenance (11 items) and BD > Misc. Expenses (14 items) are also long, but a split there is not needed to start.

## 7. How the tree is stored

```
expense_categories
id | parent_id | office | name                    | type    | default_settlement
1  | NULL      | UK     | Digital Marketing       | opex    | cash_out      (category)
2  | 1         | UK     | All Ads                 | opex    | cash_out      (sub-group)
3  | 2         | UK     | Debenhams Ads           | opex    | netted_from_payout   (leaf = item)
```

- Depth is not limited. The entry form shows one dropdown per level and the Save button works only on a leaf.
- Reports group by any level (item, sub-group, category, office) by walking `parent_id`.
- Adding a new office is a new root with `office = 'AE'` and its own tree.
