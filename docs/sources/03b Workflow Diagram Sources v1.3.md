# Workflow-diagram-sources.md — Dania Baibars System

Prepared by Baianati · Version 1.3 · 2026-12-20 · Companion to the Workflow Document v1.3 (BRD v4.4, FSD v1.5)

## About this file

- The original Mermaid source file of Workflow v1.0 was not stored in the project. This file rebuilds all diagrams from the tables of the Workflow Document: step tables become swimlane flowcharts (one subgraph per lane), transition tables become state diagrams, and the navigation maps follow FSD §4.4 and Workflow section f.
- The tables in the Workflow Document are the reference. If a diagram here and a table there differ, the table wins and this file is regenerated.
- Exception paths common to every save (W-901, E-905, E-903, E-904, E-900, E-902) are not drawn, as stated in Workflow section 0.
- When the Workflow Document changes, update the table first, then this file, and add a change-log line in both.

**Change log**

| Date | Version | Change | Requested by |
| --- | --- | --- | --- |
| 2026-12-09 | 1.2 | File rebuilt from the Workflow Document v1.2 tables: 88 diagrams (WF-00 to WF-104) | Baianati |
| 2026-12-20 | 1.3 | Loyalty points (Workflow v1.3): flowcharts regenerated from the v1.3 step tables (changed: WF-10, WF-11, WF-16, WF-19, WF-25, WF-27, WF-40, WF-43, WF-95); new WF-51 (earn and redeem, with its two decisions) and WF-85 (points balance); state, scheduled-job and navigation diagrams unchanged. 90 diagrams | Baianati |

**Count:** 90 diagrams.

## WF-00 · System context: roles, portals, integrations

```mermaid
flowchart LR
    n1["Internal system"]
    n2["WhatsApp provider"]
    n1 -->|"Approved template messages with booking data, never prices or costs to warehouse staff"| n2
    n2 -->|"Delivery result only (sent or failed). Replies from people do not enter the system"| n1
    n3["Website"]
    n1 -->|"Items marked 'show on website' with English name, photo and price display mode, site texts from SET-12"| n3
    n4["Branch WhatsApp"]
    n3 -->|"Prefilled message with item name and link, no booking or payment on the site"| n4
    n5["Review page"]
    n5 -->|"One review per booking token, read-only after submit"| n1
    n6["Scheduled jobs"]
    n6 -->|"Reminders, 48-hour checks, retries, backup, clean-up"| n1
    n7["Backup storage"]
    n1 -->|"Daily encrypted copy of data and photos at 02:00, failure raises N-32 to SA"| n7
```

## WF-01 · System admin (SA) journey: go-live to daily support

```mermaid
flowchart TD
    start(["Start: system installed on the server"])
    subgraph L_SA["SA · System admin"]
        s1["1. Log in with the install account<br/>AUTH-01"]
        s2["2. Enter provider, number and keys, test the connection<br/>SET-11"]
        s3["3. Fix rejected templates and resubmit<br/>SET-05"]
        s4["4. Create the first admin account<br/>SET-02"]
        s6["6. Watch the daily backup and error log, act on N-32<br/>SET-11"]
    end
    subgraph L_SYS["SYS · System"]
        s5["5. Send N-30 with temporary password"]
    end
    finish(["End: first admin account live, WhatsApp provider connected, templates approved, daily backup running and watched"])
    start --> s1 --> s2 --> s3 --> s4 --> s5 --> s6 --> finish
```

## WF-02 · Admin (AD) journey: first login to month-end

```mermaid
flowchart TD
    start(["Start: AD receives N-30"])
    subgraph L_AD["AD · Admin"]
        s1["1. First login, set own password<br/>AUTH-01, AUTH-03"]
        s2["2. Set branches, boxes, reference lists, contract, general settings, templates<br/>SET-03..07"]
        s3["3. Build catalogue, items, products, import Excel data<br/>CAT-01..06, INV-01..04, SET-08"]
        s4["4. Create staff accounts<br/>SET-01, SET-02"]
        s5["5. Publish website content<br/>SET-12"]
        s6["6. Run the day from the dashboard, act on alerts<br/>DSH-01"]
        s7["7. Confirm revenue and close each branch box<br/>FIN-01, FIN-04"]
        s8["8. Month end: commissions, salary statements, summary<br/>COM-01, COM-02, RPT-05"]
    end
    finish(["End: business set up, daily operation under control, month closed with salary statements marked paid"])
    start --> s1 --> s2 --> s3 --> s4 --> s5 --> s6 --> s7 --> s8 --> finish
```

## WF-03 · Employee (EM) journey: first login to commission

```mermaid
flowchart TD
    start(["Start: EM receives N-30"])
    subgraph L_EM["EM · Employee"]
        s1["1. First login<br/>AUTH-01, AUTH-03"]
        s2["2. Read morning summary, open My day<br/>DSH-02"]
        s3["3. Create booking of the right type<br/>BKG-02..06"]
        s4["4. Take deposit to confirm, assign team, fill arrangements, print contract<br/>BKG-10, BKG-09, ORG-01, DOC-01"]
        s5["5. Follow payments, confirmations and changes<br/>BKG-07"]
        s6["6. Confirm completion<br/>BKG-15"]
        s7["7. See monthly bookings, sales, commission<br/>COM-01, DSH-02"]
    end
    finish(["End: bookings created, confirmed, run and closed, commission visible in COM-01"])
    start --> s1 --> s2 --> s3 --> s4 --> s5 --> s6 --> s7 --> finish
```

## WF-04 · Warehouse staff (WH) journey: task to returned goods

```mermaid
flowchart TD
    start(["Start: first login, then N-17, N-25 or N-26"])
    subgraph L_WH["WH · Warehouse"]
        s1["1. Log in, lands on My tasks<br/>AUTH-01, WH-01"]
        s2["2. Prepare and confirm ready with photos<br/>WH-02"]
        s3["3. Photograph and confirm return<br/>WH-03"]
        s4["4. Receive shipment with photo<br/>WH-04, WH-05"]
        s5["5. Check warehouse items and quantities<br/>WH-06"]
    end
    finish(["End: every confirmed booking's warehouse items prepared and returned with photos, every incoming shipment received"])
    start --> s1 --> s2 --> s3 --> s4 --> s5 --> finish
```

## WF-05 · Website visitor (VIS) journey: browse to WhatsApp order

```mermaid
flowchart TD
    start(["Start: visitor opens the website"])
    subgraph L_VIS["VIS · Visitor"]
        s1["1. Open home, switch language if needed<br/>WEB-01"]
        s2["2. Browse services, packages, kosha and decor, products, gallery, branches<br/>WEB-02..05, WEB-07, WEB-08"]
        s3["3. Open item, choose branch, order via WhatsApp<br/>WEB-06"]
    end
    subgraph L_EM["EM · Employee"]
        s4["4. Handle the chat and record the booking<br/>BKG-02..06"]
    end
    finish(["End: visitor opens a WhatsApp chat with the chosen branch carrying a ready message, staff create the booking in the system"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-06 · Customer (CUS) journey: confirmation to review

```mermaid
flowchart TD
    start(["Start: EM confirms the customer's booking"])
    subgraph L_SYS["SYS · System"]
        s1["1. Send N-01 on confirmation"]
        s2["2. Send N-07, N-06 or N-05 on change, postponement or cancellation"]
        s3["3. Send N-08 on the event morning"]
        s5["5. Send N-12 with the review link"]
    end
    subgraph L_EM["EM · Employee"]
        s4["4. Confirm completion<br/>BKG-15"]
    end
    subgraph L_CUS["CUS · Customer"]
        s6["6. Submit stars and notes once<br/>WEB-09"]
    end
    finish(["End: customer received confirmation, updates, day reminder and the review link, and submitted one review"])
    start --> s1 --> s2 --> s3 --> s4 --> s5 --> s6 --> finish
```

## WF-07 · Freelancer (FL) and supplier (SUP) journey: messages only

```mermaid
flowchart TD
    start(["Start: FL assigned to a confirmed booking, or SUP linked to external stock on a confirmed booking"])
    subgraph L_SYS["SYS · System"]
        s1["1. Send N-02 or N-10 when confirmed"]
        s3["3. Warn N-20 or N-21 if still unconfirmed within 48 hours"]
        s4["4. Send N-09 on the event morning"]
    end
    subgraph L_EM["EM · Employee"]
        s2["2. Mark the assignment or supplier confirmed after the reply<br/>BKG-07, FRL-03, INV-05"]
        s5["5. Pay the amount due<br/>FIN-02, FRL-03, SUP-03"]
    end
    finish(["End: they know when, where and what, EM marked them confirmed by hand, they get paid from FIN-02"])
    start --> s1 --> s2 --> s3 --> s4 --> s5 --> finish
```

## WF-10 · Create an event booking (draft or confirmed)

```mermaid
flowchart TD
    start(["Start: '+ New booking' in BKG-01, DSH-01, DSH-02, bottom bar, or '+ booking on this day' in CAL-02"])
    subgraph L_EM["EM · Employee"]
        s1["1. Choose 'Event'<br/>BKG-02"]
        s2["2. Fill basics, pick or add customer (credit and loyalty points balance shown), duplicate phone check<br/>BKG-03 step 1, CMP-10, CUS-02"]
        s3["3. Add package and lines with editable prices, see clash warnings<br/>BKG-03 step 2, BKG-08"]
        s4["4. Assign team, roles, amounts, colours, transport<br/>BKG-03 step 3, BKG-09"]
        s5["5. Enter deposit with its method (cash, CliQ, transfer, customer credit or loyalty points) and optional security, save as draft or confirm<br/>BKG-03 step 4"]
    end
    subgraph L_SYS["SYS · System"]
        s6["6. Run confirmation effects"]
    end
    finish(["End: booking saved as draft (no side effects) or confirmed with deposit and all confirmation effects"])
    start --> s1 --> s2 --> s3 --> s4 --> s5 --> s6 --> finish
```

## WF-11 · Henna drawing booking

```mermaid
flowchart TD
    start(["Start: 'Henna drawing' in BKG-02"])
    subgraph L_EM["EM · Employee"]
        s1["1. Fill the short henna form<br/>BKG-04"]
        s2["2. Record payment (loyalty points allowed when the customer has enough), tick 'finish now' when paid in full<br/>BKG-04"]
    end
    subgraph L_SYS["SYS · System"]
        s3["3. Save Confirmed or Completed, revenue entry, henna share"]
    end
    finish(["End: henna booking saved Confirmed (or Completed if 'finish now'), payment recorded, henna share recalculated for the creator"])
    start --> s1 --> s2 --> s3 --> finish
```

## WF-12 · Rental booking: confirm, deliver, collect, close

```mermaid
flowchart TD
    start(["Start: 'Item rental' in BKG-02"])
    subgraph L_EM["EM · Employee"]
        s1["1. Fill rental form and items<br/>BKG-05, BKG-08"]
        s2["2. Take deposit to confirm (or draft)<br/>BKG-05, BKG-10"]
        s4["4. Mark delivered, then collected<br/>BKG-07 no. 14, no. 15"]
        s6["6. Settle and confirm completion<br/>BKG-10, BKG-15"]
    end
    subgraph L_WH["WH · Warehouse"]
        s3["3. Prepare warehouse items<br/>WH-02"]
        s5["5. Confirm return with photos<br/>WH-03"]
    end
    finish(["End: items delivered and collected back, balance zero, booking Completed"])
    start --> s1 --> s2 --> s3 --> s4 --> s5 --> s6 --> finish
```

## WF-13 · Product sale with ready and made-to-order products

```mermaid
flowchart TD
    start(["Start: 'Product sale' in BKG-02"])
    subgraph L_EM["EM · Employee"]
        s1["1. Fill sale with ready and made-to-order products<br/>BKG-06, BKG-08"]
        s3["3. Advance made-to-order line statuses<br/>BKG-07 no. 24"]
        s4["4. Record payments, confirm completion<br/>BKG-10, BKG-15"]
    end
    subgraph L_SYS["SYS · System"]
        s2["2. Save Confirmed, deduct ready stock"]
    end
    finish(["End: sale Confirmed with stock deducted, made-to-order lines tracked to Delivered, sale Completed when all delivered and balance zero"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-14 · Edit a booking and send change messages

```mermaid
flowchart TD
    start(["Start: 'Edit' in BKG-07 no. 6 or BKG-01 '⋮ Edit'"])
    subgraph L_EM["EM · Employee"]
        s1["1. Open edit, blocked for Completed or Cancelled<br/>BKG-07 no. 6"]
        s2["2. Change fields and lines<br/>BKG-03..06, BKG-08"]
        s3["3. Review the recipients list and save<br/>BKG-03 no. 29 (C-113)"]
    end
    subgraph L_SYS["SYS · System"]
        s4["4. Send only the affected messages, update tasks, payables, commission"]
    end
    finish(["End: changes saved, only the people affected get messages (BR-123), warehouse tasks and payables follow the change"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-15 · Team assignment, confirmation and removal

```mermaid
flowchart TD
    start(["Start: '+ Assign person' in BKG-03 step 3 or BKG-07 Team tab no. 27"])
    subgraph L_EM["EM · Employee"]
        s1["1. Choose person, role, amount, colour<br/>BKG-09"]
        s3["3. Mark confirmed after the reply<br/>BKG-07 no. 30, FRL-03 no. 12"]
        s4["4. Remove or replace, N-04 sent<br/>BKG-07 no. 29"]
        s5["5. Resend a failed message<br/>BKG-07 no. 31, MSG-01"]
    end
    subgraph L_SYS["SYS · System"]
        s2["2. Create payable, send N-02 or N-27 if confirmed"]
    end
    finish(["End: person assigned with role, amount and colour, message sent if the booking is confirmed, confirmation marked by EM"])
    start --> s1 --> s2 --> s3 --> s4 --> s5 --> finish
```

## WF-16 · Record a customer payment (deposit, instalment, final)

```mermaid
flowchart TD
    start(["Start: 'Record payment' in BKG-07 no. 7 or no. 35, or an uncollected-amount card in DSH-01, DSH-02"])
    subgraph L_EM["EM · Employee"]
        s1["1. Enter amount, method (cash, CliQ, transfer, customer credit or loyalty points), box, time<br/>BKG-10"]
        s4["4. Print receipt<br/>DOC-02"]
    end
    subgraph L_SYS["SYS · System"]
        s2["2. Validate remaining, credit, points (minimum, balance, whole points: E-127, E-128, E-129), closed day"]
        s3["3. Save payment and revenue entry, confirm a draft"]
    end
    finish(["End: payment saved, revenue entry pending confirmation, receipt available, a draft becomes Confirmed"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-17 · Security deposit and fines

```mermaid
flowchart TD
    start(["Start: '+ Record security', 'Refund security' or '+ Fine' in BKG-07 'Security and fines' tab"])
    subgraph L_EM["EM · Employee"]
        s1["1. Record security with its type<br/>BKG-11"]
        s2["2. Add fine, collect now, from security or later<br/>BKG-12"]
        s3["3. Refund refundable security net of fines<br/>BKG-11"]
        s4["4. Cancel a fine with reason<br/>BKG-07 no. 41"]
    end
    finish(["End: security held or non-refundable, fines recorded, refundable security returned net of fines"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-18 · Postpone a booking or set its new date

```mermaid
flowchart TD
    start(["Start: 'More → Postpone' or 'Set date' in BKG-07 no. 11"])
    subgraph L_EM["EM · Employee"]
        s1["1. Choose new date or no date<br/>BKG-13"]
    end
    subgraph L_SYS["SYS · System"]
        s2["2. Change status or date, move payables, hold or update tasks"]
        s3["3. Send N-06 and N-18"]
    end
    finish(["End: booking keeps its deposit, it moves to a new date or waits as Postponed, everyone affected is told"])
    start --> s1 --> s2 --> s3 --> finish
```

## WF-19 · Cancel a booking

```mermaid
flowchart TD
    start(["Start: 'More → Cancel booking' in BKG-07 no. 12"])
    subgraph L_EM["EM · Employee"]
        s1["1. Write reason, read impact<br/>BKG-14"]
    end
    subgraph L_SYS["SYS · System"]
        s2["2. Credit customer or keep revenue, points-paid amounts go back as points, earned points stay"]
        s3["3. Cancel payables and tasks, return stock, reverse commission"]
        s4["4. Send N-05 and N-18"]
    end
    finish(["End: status Cancelled, paid money becomes customer credit, open obligations cancelled, everyone told"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-20 · Confirm completion and send the review link

```mermaid
flowchart TD
    start(["Start: 'Confirm completion' in BKG-07 no. 13"])
    subgraph L_EM["EM · Employee"]
        s1["1. Run the checklist<br/>BKG-15"]
    end
    subgraph L_SYS["SYS · System"]
        s2["2. Block on balance, date, undelivered lines, warn on returns and security"]
        s3["3. Complete, send N-12"]
    end
    finish(["End: booking Completed and read-only except payments, fines and security refund (A-27), review link sent if number and setting on"])
    start --> s1 --> s2 --> s3 --> finish
```

## WF-21 · Transfer booking follow-up

```mermaid
flowchart TD
    start(["Start: 'More → Transfer follow-up' in BKG-07 no. 17, or deactivating a user with open bookings (WF-42)"])
    subgraph L_EM["EM · Employee"]
        s1["1. Pick the new follower<br/>BKG-16"]
    end
    subgraph L_SYS["SYS · System"]
        s2["2. Change follower, notify"]
    end
    finish(["End: another active user is the follower, the creator (commission owner) never changes (BR-039)"])
    start --> s1 --> s2 --> finish
```

## WF-22 · Copy a booking, delete a draft

```mermaid
flowchart TD
    start(["Start: 'Copy booking' in BKG-07 no. 16 or BKG-01, 'Delete draft' in BKG-07 no. 18"])
    subgraph L_EM["EM · Employee"]
        s1["1. Copy with a new date<br/>BKG-17"]
        s3["3. Delete a draft to trash<br/>BKG-07 no. 18"]
    end
    subgraph L_SYS["SYS · System"]
        s2["2. Create new draft and open it<br/>BKG-03..06"]
    end
    finish(["End: a new draft with a new number opens in its form, or the draft is in the trash and can be restored by AD (WF-45)"])
    start --> s1 --> s2 --> s3 --> finish
```

## WF-23 · Arrangements and the daily arrangements report

```mermaid
flowchart TD
    start(["Start: 'Arrangements' in BKG-07 no. 8 or no. 20, BKG-01 '⋮ Arrangements', 'Issue arrangements' in BKG-01, More menu or RPT-01"])
    subgraph L_EM["EM · Employee"]
        s1["1. Fill arrangement lines per category<br/>ORG-01"]
        s2["2. Generate the day report<br/>ORG-02"]
        s3["3. Print, save or share<br/>ORG-02, CMP-12"]
    end
    finish(["End: each event has its arrangement lines, the one-day report is printed, saved as PDF or image, or shared"])
    start --> s1 --> s2 --> s3 --> finish
```

## WF-24 · Print contract and payment receipt

```mermaid
flowchart TD
    start(["Start: 'Print contract' in BKG-07 no. 9 or BKG-01 ⋮, 'Receipt' on a payment line, after S-109, or in FIN-01"])
    subgraph L_EM["EM · Employee"]
        s1["1. Open contract preview<br/>DOC-01"]
        s2["2. Open receipt<br/>DOC-02"]
        s3["3. Print or save PDF<br/>DOC-01 no. 2, no. 3"]
    end
    finish(["End: contract or receipt printed or downloaded as PDF, without costs or freelancer amounts (BR-071)"])
    start --> s1 --> s2 --> s3 --> finish
```

## WF-25 · Customer records, customer credit and loyalty points

```mermaid
flowchart TD
    start(["Start: CUS-01 '+ Customer', CUS-03 'Edit', or the customer picker CMP-10 inside a booking form"])
    subgraph L_EM["EM · Employee"]
        s1["1. Search, list, filter customers<br/>CUS-01"]
        s2["2. Add or edit, duplicate phone check<br/>CUS-02, CMP-10"]
        s3["3. View profile, bookings, credit, loyalty points and their history, reviews<br/>CUS-03"]
    end
    subgraph L_AD["AD · Admin"]
        s4["4. Delete a customer without bookings<br/>CUS-03 no. 5"]
    end
    finish(["End: one record per phone number (BR-101), credit from cancellations and the loyalty points balance visible and usable as payment methods"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-26 · Freelancer records and statement

```mermaid
flowchart TD
    start(["Start: FRL-01 '+ Freelancer', FRL-03 'Edit', or the quick add inside BKG-09"])
    subgraph L_EM["EM · Employee"]
        s1["1. List and filter freelancers<br/>FRL-01"]
        s2["2. Add or edit<br/>FRL-02"]
        s3["3. View statement, pay, print<br/>FRL-03"]
        s4["4. Deactivate, activate or delete<br/>FRL-01, FRL-03"]
    end
    finish(["End: freelancer saved with roles and WhatsApp number, statement shows assignments, amounts due and paid"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-27 · Confirm or cancel revenue entries

```mermaid
flowchart TD
    start(["Start: FIN-01 open (menu, DSH-01 card 10, FIN-04 'Review pending')"])
    subgraph L_EM["EM · Employee"]
        s1["1. Filter pending entries<br/>FIN-01"]
        s2["2. Confirm one or many, an eligible payment earns the customer loyalty points<br/>FIN-01 no. 5, no. 7"]
        s3["3. Cancel with reason, W-127 shows any points that will be deducted<br/>FIN-01 no. 6"]
    end
    finish(["End: each entry Confirmed or Cancelled with reason, daily net counts confirmed entries only, loyalty points follow every confirmation and cancellation"])
    start --> s1 --> s2 --> s3 --> finish
```

## WF-28 · Pay amounts due (freelancers, suppliers, external costs)

```mermaid
flowchart TD
    start(["Start: 'Record payment' or 'Pay selected' in FIN-02, FRL-03, or 'Record supplier payment' in SUP-03"])
    subgraph L_EM["EM · Employee"]
        s1["1. Select due lines or supplier<br/>FIN-02, FRL-03, SUP-03"]
        s2["2. Enter amount, method, box<br/>FIN-02 no. 6, SUP-03 no. 4"]
        s4["4. Undo a payment or cancel a payable with reason<br/>FIN-02 no. 9, no. 10"]
    end
    subgraph L_SYS["SYS · System"]
        s3["3. Record outflow, settle payables"]
    end
    finish(["End: outflow recorded from a branch box, payable Paid when fully settled"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-29 · Standalone income or expense

```mermaid
flowchart TD
    start(["Start: '+ Standalone income' in FIN-01 or '+ Standalone expense' in FIN-02"])
    subgraph L_EM["EM · Employee"]
        s1["1. Enter the standalone movement<br/>FIN-03"]
        s2["2. Link to a booking if it belongs to one<br/>FIN-03"]
    end
    finish(["End: income Pending, or expense Paid now or Due, optionally linked to a booking by hand (BR-092)"])
    start --> s1 --> s2 --> finish
```

## WF-30 · Daily box closing and reopening

```mermaid
flowchart TD
    start(["Start: 'Close day' in FIN-04, DSH-01 card 9"])
    subgraph L_EM["EM · Employee"]
        s1["1. Review daily summary per branch<br/>FIN-04"]
        s2["2. Confirm pending entries first<br/>FIN-01"]
        s3["3. Close the day<br/>FIN-04 no. 3"]
    end
    subgraph L_AD["AD · Admin"]
        s4["4. Reopen with reason<br/>FIN-04 no. 4"]
    end
    finish(["End: day closed and locked, reopened only by an admin with a reason (A-10)"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-31 · Warehouse preparation task

```mermaid
flowchart TD
    start(["Start: a booking with items located in 'Warehouse' is confirmed (BR-061)"])
    subgraph L_SYS["SYS · System"]
        s1["1. Create prep and return tasks, notify"]
        s5["5. Update, hold or cancel the task on booking change"]
    end
    subgraph L_WH["WH · Warehouse"]
        s2["2. Open task, tick items, upload photos<br/>WH-01, WH-02"]
        s3["3. Confirm ready<br/>WH-02 no. 4"]
    end
    subgraph L_EM["EM · Employee"]
        s4["4. See status and photos<br/>BKG-07, INV-06"]
    end
    finish(["End: items prepared and photographed, staff see 'ready' with photos in BKG-07 and INV-06"])
    start --> s1 --> s2 --> s3 --> s4 --> s5 --> finish
```

## WF-32 · Warehouse return task

```mermaid
flowchart TD
    start(["Start: the event (or rental return) date arrives, N-26 the next morning if still open"])
    subgraph L_WH["WH · Warehouse"]
        s1["1. Open return task from the event day<br/>WH-01, WH-03"]
        s2["2. Photograph and confirm<br/>WH-03"]
    end
    subgraph L_EM["EM · Employee"]
        s3["3. Check photos, add fine if needed<br/>BKG-07, BKG-12"]
    end
    finish(["End: returned items photographed and confirmed, the photos are the reference for damage or loss (no damage entry in the task, BR-063)"])
    start --> s1 --> s2 --> s3 --> finish
```

## WF-33 · Purchase order, shipment receipt, stock and average cost

```mermaid
flowchart TD
    start(["Start: '+ Purchase order' in SUP-04, SUP-03 or INV-03"])
    subgraph L_EM["EM · Employee"]
        s1["1. Create purchase order<br/>SUP-05"]
        s5["5. Cancel an unpaid order if needed<br/>SUP-04 no. 5"]
    end
    subgraph L_SYS["SYS · System"]
        s2["2. Create shipment and payable, notify WH"]
        s4["4. Add quantity, recalc average cost"]
    end
    subgraph L_WH["WH · Warehouse"]
        s3["3. Receive with photo<br/>WH-04, WH-05"]
    end
    finish(["End: shipment received with photo, product quantity and average cost updated, supplier payable created"])
    start --> s1 --> s2 --> s3 --> s4 --> s5 --> finish
```

## WF-34 · External (supplier) stock on a booking

```mermaid
flowchart TD
    start(["Start: '+ Item from supplier' in a booking form (BKG-08)"])
    subgraph L_EM["EM · Employee"]
        s1["1. Add supplier item with dates and cost<br/>BKG-08"]
        s3["3. Mark supplier confirmed<br/>BKG-07, INV-05"]
        s4["4. Mark received, then returned<br/>INV-05"]
    end
    subgraph L_SYS["SYS · System"]
        s2["2. Send N-10, create cost payable"]
    end
    finish(["End: item ordered from the supplier, collected, returned to the supplier, cost paid"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-35 · Own items and products maintenance

```mermaid
flowchart TD
    start(["Start: INV-01 or INV-03 '+ Add', or a row"])
    subgraph L_EM["EM · Employee"]
        s1["1. Add or edit rental item<br/>INV-01, INV-02"]
        s2["2. Add or edit product (ready or made-to-order)<br/>INV-03, INV-04"]
    end
    subgraph L_WH["WH · Warehouse"]
        s3["3. View warehouse stock<br/>WH-06"]
    end
    finish(["End: items and products with location, quantity, per-branch prices, photos and website settings"])
    start --> s1 --> s2 --> s3 --> finish
```

## WF-36 · Catalogue: services, kosha with options, packages

```mermaid
flowchart TD
    start(["Start: CAT-01, CAT-03 or CAT-05 '+ Add', or a row"])
    subgraph L_EM["EM · Employee"]
        s1["1. Manage services<br/>CAT-01, CAT-02"]
        s2["2. Manage kosha and its options<br/>CAT-03, CAT-04"]
        s3["3. Manage packages<br/>CAT-05, CAT-06"]
    end
    finish(["End: catalogue element saved with per-branch prices, usable in bookings, shown on the website if switched on"])
    start --> s1 --> s2 --> s3 --> finish
```

## WF-37 · Supplier records and statement

```mermaid
flowchart TD
    start(["Start: SUP-01 '+ Supplier' or a row"])
    subgraph L_EM["EM · Employee"]
        s1["1. List, add, edit suppliers<br/>SUP-01, SUP-02"]
        s2["2. View statement and act<br/>SUP-03"]
    end
    finish(["End: supplier saved, statement shows due from bookings and purchases, paid, remaining (BR-160)"])
    start --> s1 --> s2 --> finish
```

## WF-38 · Message log monitoring and resend

```mermaid
flowchart TD
    start(["Start: N-22 'message failed', MSG-01 menu, or BKG-07 'Message log'"])
    subgraph L_SYS["SYS · System"]
        s1["1. Mark failed, notify N-22"]
    end
    subgraph L_EM["EM · Employee"]
        s2["2. Open log filtered, read text and attempts<br/>MSG-01"]
        s3["3. Resend one or many<br/>MSG-01 no. 5, no. 7"]
    end
    finish(["End: every failed message resent or knowingly left, stale messages are not resent"])
    start --> s1 --> s2 --> s3 --> finish
```

## WF-39 · Review follow-up

```mermaid
flowchart TD
    start(["Start: N-24 'new review', or REV-01 menu"])
    subgraph L_SYS["SYS · System"]
        s1["1. Notify on new review"]
    end
    subgraph L_EM["EM · Employee"]
        s2["2. Read, filter, export<br/>REV-01, REV-02"]
    end
    finish(["End: staff read the review, see averages and distribution, and act outside the system if needed"])
    start --> s1 --> s2 --> finish
```

## WF-40 · Dashboards and reports

```mermaid
flowchart TD
    start(["Start: login (DSH-01, DSH-02), RPT-01 menu, BKG-01 'Today's report' or 'Period report', FIN-01 'Period report'"])
    subgraph L_AD["AD · Admin"]
        s1["1. Daily dashboard<br/>DSH-01"]
    end
    subgraph L_EM["EM · Employee"]
        s2["2. My day and monthly achievement<br/>DSH-02"]
    end
    subgraph L_ADEM["AD and EM"]
        s3["3. Pick report from the centre<br/>RPT-01"]
        s4["4. Run, print, export reports<br/>RPT-02..05"]
    end
    finish(["End: the right figures on screen, printed or exported"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-41 · Commissions, henna share and monthly salary statement

```mermaid
flowchart TD
    start(["Start: month view in COM-01, month end"])
    subgraph L_SYS["SYS · System"]
        s1["1. Create and adjust commission and henna lines"]
    end
    subgraph L_AD["AD · Admin"]
        s2["2. Review month<br/>COM-01"]
        s3["3. Adjust, save, mark paid, print<br/>COM-02"]
    end
    subgraph L_EM["EM · Employee"]
        s4["4. See own commission<br/>COM-01, DSH-02"]
    end
    finish(["End: each employee's statement = base salary + commissions + henna share + adjustments, marked Paid by the admin without a box movement (A-66)"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-42 · User accounts: create, resend login, deactivate, activate

```mermaid
flowchart TD
    start(["Start: SET-01 '+ User' or row menu"])
    subgraph L_AD["AD · Admin"]
        s1["1. Create user with role and branch<br/>SET-02"]
        s3["3. Resend login details<br/>SET-01 no. 4"]
        s4["4. Deactivate with hand-over of open bookings<br/>SET-01 no. 5"]
        s5["5. Activate again<br/>SET-01 no. 6"]
    end
    subgraph L_SYS["SYS · System"]
        s2["2. Generate temporary password, send N-30"]
    end
    finish(["End: account active with login details sent, or deactivated with open bookings handed over (BR-005)"])
    start --> s1 --> s2 --> s3 --> s4 --> s5 --> finish
```

## WF-43 · Business settings and reference lists

```mermaid
flowchart TD
    start(["Start: Settings menu: SET-03 branches, SET-04 lists, SET-06 contract, SET-07 general"])
    subgraph L_AD["AD · Admin"]
        s1["1. Manage branches and boxes<br/>SET-03"]
        s2["2. Manage reference lists<br/>SET-04"]
        s3["3. Edit contract text and terms<br/>SET-06"]
        s4["4. Edit rates, timings and loyalty point settings (JOD per point, minimum redemption, points per JOD, C-806)<br/>SET-07"]
    end
    finish(["End: branches, boxes, lists, contract text and rules ready, changes apply to what is created or calculated after saving (SET-07)"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-44 · Import data from Excel

```mermaid
flowchart TD
    start(["Start: 'Settings → Import data' SET-08"])
    subgraph L_AD["AD · Admin"]
        s1["1. Download template<br/>SET-08 no. 1"]
        s2["2. Upload and check<br/>SET-08 no. 2, no. 3"]
        s3["3. Import valid rows<br/>SET-08 no. 4"]
    end
    finish(["End: valid rows imported, invalid rows downloadable with reasons, imported bookings Confirmed with an opening-balance payment and no messages (A-91)"])
    start --> s1 --> s2 --> s3 --> finish
```

## WF-45 · Trash and audit log

```mermaid
flowchart TD
    start(["Start: 'Settings → Trash' SET-09, 'Settings → Audit log' SET-10"])
    subgraph L_AD["AD · Admin"]
        s1["1. Restore from trash<br/>SET-09"]
        s2["2. Review audit log<br/>SET-10"]
    end
    finish(["End: a deleted record restored to its previous state, or the history of any record reviewed"])
    start --> s1 --> s2 --> finish
```

## WF-46 · WhatsApp provider and message templates

```mermaid
flowchart TD
    start(["Start: SET-11 by SA, SET-05 by AD"])
    subgraph L_SA["SA · System admin"]
        s1["1. Set provider and test<br/>SET-11"]
    end
    subgraph L_AD["AD · Admin"]
        s2["2. Edit template text, preview, test<br/>SET-05"]
        s4["4. Switch a template on or off<br/>SET-05 no. 7"]
    end
    subgraph L_WA["WA · WhatsApp provider"]
        s3["3. Approve or reject"]
    end
    finish(["End: provider connected, every template approved and switched on, changed texts approved before use"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-47 · Website content management

```mermaid
flowchart TD
    start(["Start: 'Settings → Website content' SET-12"])
    subgraph L_AD["AD · Admin"]
        s1["1. Edit site texts and photos<br/>SET-12"]
        s2["2. Preview and publish<br/>SET-12 no. 5, no. 6"]
    end
    finish(["End: home texts, featured items, gallery, branch info and social links published in Arabic and English"])
    start --> s1 --> s2 --> finish
```

## WF-48 · Website browsing and order via WhatsApp

```mermaid
flowchart TD
    start(["Start: visitor opens any website address"])
    subgraph L_VIS["VIS · Visitor"]
        s1["1. Browse pages in Arabic or English<br/>WEB-01..05, WEB-07, WEB-08"]
        s2["2. Open item, choose branch<br/>WEB-06"]
        s3["3. Open WhatsApp with ready message<br/>WEB-06 no. 4, no. 5"]
        s4["4. Unknown address lands on not found<br/>WEB-10"]
    end
    finish(["End: visitor sees only published, visible items with the chosen price mode and reaches the branch WhatsApp"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-49 · Customer submits a review

```mermaid
flowchart TD
    start(["Start: customer opens the N-12 link"])
    subgraph L_CUS["CUS · Customer"]
        s1["1. Open link<br/>WEB-09"]
        s2["2. Rate and send once<br/>WEB-09 no. 1"]
    end
    subgraph L_SYS["SYS · System"]
        s3["3. Save and notify"]
    end
    finish(["End: one review saved for the booking, staff notified"])
    start --> s1 --> s2 --> s3 --> finish
```

## WF-50 · Global search and notification centre

```mermaid
flowchart TD
    start(["Start: search icon GEN-01 or bell NTF-01 in the header CMP-01"])
    subgraph L_EM["EM · Employee"]
        s1["1. Search from anywhere<br/>GEN-01"]
    end
    subgraph L_User["User · Any internal user"]
        s2["2. Open notification list and targets<br/>NTF-01"]
    end
    finish(["End: the user reaches the right record from one place, notifications marked read"])
    start --> s1 --> s2 --> finish
```

## WF-51 · Loyalty points: earn on confirmed payments, redeem as a payment method

```mermaid
flowchart TD
    start(["Start: a payment on a booking with a customer is recorded, confirmed or cancelled, or the booking is cancelled"])
    subgraph L_EM["EM · Employee"]
        s1["1. Pick the customer, the points balance shows under the field<br/>CMP-10, BKG-03..06"]
        s2["2. Choose 'Loyalty points' and enter the amount: whole points (E-129), at least the minimum (E-127), within the balance (E-128) and the remaining<br/>BKG-03..06, BKG-10, BKG-12"]
        s4["4. Confirm revenue entries<br/>FIN-01 no. 5, no. 7"]
        s6["6. Cancel an entry with reason, W-127 shows the points to deduct<br/>FIN-01 no. 6"]
    end
    subgraph L_SYS["SYS · System"]
        s3["3. Save the payment and a Pending entry outside the box, deduct the points 'used in booking'"]
        d5{"5. Eligible payment? Deposit, instalment or final in cash, CliQ or transfer"}
        s5y["Booking points = floor(confirmed eligible total ÷ JOD per point), add the positive difference 'earned from booking'"]
        s5n["No points: security, fine, customer credit, loyalty points, opening balance"]
        d7{"7. Which payment was cancelled?"}
        s7a["Points payment: its points are returned"]
        s7b["Confirmed eligible payment: booking points recalculated, difference deducted, balance may go negative"]
        s7c["Any other payment: no points change"]
        s8["8. Booking cancelled: points payments return as points, earned points stay, the rest becomes customer credit<br/>BKG-14"]
    end
    finish(["End: the points balance in CUS-03 matches every confirmed eligible payment, redemption and cancellation, the redeemed value lowers booking profit and never enters a box"])
    start --> s1 --> s2 --> s3 --> s4 --> d5
    d5 -->|"Yes"| s5y --> s6
    d5 -->|"No"| s5n --> s6
    s6 --> d7
    d7 -->|"Points payment"| s7a --> s8
    d7 -->|"Eligible confirmed payment"| s7b --> s8
    d7 -->|"Other"| s7c --> s8
    s8 --> finish
```

## WF-60 · Event booking lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Draft" as st1
    state "Confirmed" as st2
    state "In trash" as st3
    state "Confirmed (new date)" as st4
    state "Postponed" as st5
    state "Cancelled" as st6
    state "Completed" as st7
    [*] --> st1 : Save as draft (branch, type, date) · EM, AD, SA
    [*] --> st2 : Save and confirm with deposit &gt; 0 · EM, AD, SA
    st1 --> st2 : First payment saved, confirm fields complete · SYS
    st1 --> st3 : Delete draft (no payments) · EM, AD, SA
    st3 --> st1 : Restore · AD, SA
    st2 --> st4 : Postpone with date · EM, AD, SA
    st2 --> st5 : Postpone without date · EM, AD, SA
    st5 --> st2 : Set date · EM, AD, SA
    st2 --> st6 : Cancel with reason · EM, AD, SA
    st5 --> st6 : Cancel with reason · EM, AD, SA
    st2 --> st7 : Balance 0 and today &gt;= event date · EM, AD, SA
```

## WF-61 · Henna drawing booking lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Confirmed" as st1
    state "Completed" as st2
    state "Cancelled" as st3
    [*] --> st1 : Save · EM, AD, SA
    [*] --> st2 : Save with 'finish now' · EM, AD, SA
    st1 --> st1 : Date or time edited (no postponement) · EM, AD, SA
    st1 --> st2 : Confirm completion · EM, AD, SA
    st1 --> st3 : Cancel with reason · EM, AD, SA
```

## WF-62 · Rental booking lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Draft" as st1
    state "Confirmed" as st2
    state "In trash" as st3
    state "Postponed" as st4
    state "Confirmed (new dates)" as st5
    state "Delivered" as st6
    state "Returned" as st7
    state "Completed" as st8
    state "Cancelled" as st9
    [*] --> st1 : Save without or with deposit · EM, AD, SA
    [*] --> st2 : Save without or with deposit · EM, AD, SA
    st1 --> st2 : First payment · SYS
    st1 --> st3 : Delete draft · EM, AD, SA
    st2 --> st4 : Postpone · EM, AD, SA
    st2 --> st5 : Postpone · EM, AD, SA
    st4 --> st2 : Set dates · EM, AD, SA
    st2 --> st6 : Deliver items (C-115) · EM, AD, SA
    st6 --> st7 : Collect items (C-116) · EM, AD, SA
    st7 --> st8 : Balance 0 · EM, AD, SA
    st2 --> st9 : Cancel with reason · EM, AD, SA
    st4 --> st9 : Cancel with reason · EM, AD, SA
```

## WF-63 · Product sale lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Confirmed" as st1
    state "Completed" as st2
    state "Cancelled" as st3
    [*] --> st1 : Save · EM, AD, SA
    [*] --> st2 : Save with 'finish sale now' · EM, AD, SA
    st1 --> st2 : All lines Delivered, balance 0 · EM, AD, SA
    st1 --> st3 : Cancel with reason · EM, AD, SA
```

## WF-64 · Made-to-order product line lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Ordered" as st1
    state "In preparation" as st2
    state "Ready" as st3
    state "Delivered" as st4
    [*] --> st1 : Line saved with delivery date · EM, AD, SA
    st1 --> st2 : Next status only · EM, AD, SA
    st2 --> st3 : Next status only · EM, AD, SA
    st3 --> st4 : Next status only · EM, AD, SA
```

## WF-65 · Revenue entry lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Pending" as st1
    state "Confirmed" as st2
    state "Cancelled" as st3
    [*] --> st1 : Payment, security, fine collected now, standalone income · SYS
    [*] --> st2 : Fine deducted from security · SYS
    st1 --> st2 : Confirm one or selected · EM, AD, SA
    st1 --> st3 : Cancel with reason · EM, AD, SA
    st2 --> st3 : Cancel with reason · EM, AD, SA
```

## WF-66 · Payable (amount due) lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Due" as st1
    state "Due (less remaining)" as st2
    state "Paid" as st3
    state "Cancelled" as st4
    [*] --> st1 : Confirmation, assignment, external line, PO, expense due · SYS
    st1 --> st2 : Partial payment · EM, AD, SA
    st1 --> st3 : Full payment · EM, AD, SA
    st3 --> st1 : Undo last payment · EM, AD, SA
    st1 --> st4 : Cancel by hand · EM, AD, SA
    st1 --> st4 : Booking cancelled, assignment removed, PO cancelled · SYS
```

## WF-67 · Direct expense lifecycle (paid now)

```mermaid
stateDiagram-v2
    direction LR
    state "Paid" as st1
    state "Cancelled" as st2
    [*] --> st1 : Security refund, expense paid now, payable payment · EM, AD, SA
    st1 --> st2 : Cancel with reason · EM, AD, SA
```

## WF-68 · Security deposit lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Held" as st1
    state "Non-refundable" as st2
    state "Held (less available)" as st3
    state "Refunded" as st4
    state "Cancelled" as st5
    [*] --> st1 : Record with type · EM, AD, SA
    [*] --> st2 : Record with type · EM, AD, SA
    st1 --> st2 : Edit type and note · EM, AD, SA
    st2 --> st1 : Edit type and note · EM, AD, SA
    st1 --> st3 : Fine from security · SYS
    st1 --> st4 : Refund (C-110) · EM, AD, SA
    st1 --> st5 : Its revenue entry cancelled · SYS
    st2 --> st5 : Its revenue entry cancelled · SYS
```

## WF-69 · Fine lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Active" as st1
    state "Active unpaid" as st2
    state "Active collected" as st3
    state "Active (not confirmed)" as st4
    state "Cancelled" as st5
    state "Active collected and Confirmed" as st6
    [*] --> st1 : Add fine (now, from security, later) · EM, AD, SA
    st2 --> st3 : Payment recorded · EM, AD, SA
    st4 --> st5 : Cancel with reason (C-111) · EM, AD, SA
    st6 --> st6 : Cancel refused E-121 · —
    st3 --> st2 : Its revenue entry cancelled · SYS
```

## WF-70 · Branch box day lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Open" as st1
    state "Closed" as st2
    [*] --> st1 : Every branch, every day · SYS
    st1 --> st2 : Close (E-402 if pending, E-405 if future) · EM, AD, SA
    st2 --> st1 : Reopen with reason · AD, SA
```

## WF-71 · Preparation task lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "New" as st1
    state "New-Edited" as st2
    state "Ready" as st3
    state "Held" as st4
    state "Cancelled" as st5
    [*] --> st1 : Booking confirmed with warehouse items (N-17) · SYS
    st1 --> st3 : Confirm ready with photo (C-501, E-502) · WH
    st2 --> st3 : Confirm ready with photo (C-501, E-502) · WH
    st1 --> st2 : Items or date edited (N-18) · SYS
    st3 --> st2 : Items or date edited (N-18) · SYS
    st1 --> st4 : Postponed without date (N-18) · SYS
    st2 --> st4 : Postponed without date (N-18) · SYS
    st3 --> st4 : Postponed without date (N-18) · SYS
    st4 --> st2 : Date set (N-18) · SYS
    st1 --> st5 : Booking cancelled or all warehouse items removed (N-18) · SYS
    st2 --> st5 : Booking cancelled or all warehouse items removed (N-18) · SYS
    st3 --> st5 : Booking cancelled or all warehouse items removed (N-18) · SYS
    st4 --> st5 : Booking cancelled or all warehouse items removed (N-18) · SYS
```

## WF-72 · Return task lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Awaiting return" as st1
    state "Awaiting" as st2
    state "Returned" as st3
    state "Held" as st4
    state "Cancelled" as st5
    [*] --> st1 : Created with the prep task, due at event end or rental return · SYS
    st2 --> st3 : Confirm with photo, not before event day (N-15) · WH
    st2 --> st4 : Postponed without date · SYS
    st4 --> st2 : Date set · SYS
    st2 --> st5 : Booking cancelled or items removed · SYS
    st4 --> st5 : Booking cancelled or items removed · SYS
```

## WF-73 · Purchase order and incoming shipment lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Awaiting" as st1
    state "Received" as st2
    state "Cancelled" as st3
    [*] --> st1 : PO saved (N-25) · EM, AD, SA
    st1 --> st1 : Edited before receipt (N-18) · EM, AD, SA
    st1 --> st2 : Receipt confirmed with photo (N-16), stock and average cost updated · WH
    st1 --> st3 : Cancel (C-601, E-602 if payments) · EM, AD, SA
```

## WF-74 · External stock item and supplier confirmation

```mermaid
stateDiagram-v2
    direction LR
    state "Ordered" as st1
    state "Received" as st2
    state "Returned to supplier" as st3
    state "Unconfirmed" as st4
    state "Confirmed" as st5
    [*] --> st1 : External line saved · EM, AD, SA
    st1 --> st2 : Mark received (S-505) · EM, AD, SA
    st2 --> st3 : Mark returned (S-505) · EM, AD, SA
    st4 --> st5 : Mark supplier confirmed (S-119) · EM, AD, SA
```

## WF-75 · Team assignment lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Not sent yet" as st1
    state "Queued" as st2
    state "Sent" as st3
    state "Failed" as st4
    state "Confirmed" as st5
    state "Removed" as st6
    [*] --> st1 : Assigned while booking is draft · EM, AD, SA
    [*] --> st2 : Assigned on confirmed booking, or booking confirmed · SYS
    st1 --> st2 : Assigned on confirmed booking, or booking confirmed · SYS
    st2 --> st3 : Provider result · WA
    st2 --> st4 : Provider result · WA
    st4 --> st2 : Resend · EM, AD, SA
    st3 --> st5 : Mark confirmed · EM, AD, SA
    st4 --> st5 : Mark confirmed · EM, AD, SA
    st1 --> st6 : Remove assignment (C-105) · EM, AD, SA
    st2 --> st6 : Remove assignment (C-105) · EM, AD, SA
    st3 --> st6 : Remove assignment (C-105) · EM, AD, SA
    st4 --> st6 : Remove assignment (C-105) · EM, AD, SA
    st5 --> st6 : Remove assignment (C-105) · EM, AD, SA
```

## WF-76 · WhatsApp message lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Queued" as st1
    state "Not sent — no number" as st2
    state "Sent" as st3
    state "Failed" as st4
    [*] --> st1 : Any WhatsApp N event · SYS
    [*] --> st2 : No number on the recipient · SYS
    st1 --> st3 : Provider accepted · WA
    st1 --> st4 : Rejected, or no answer after 3 tries (N-22) · WA, SYS
    st4 --> st1 : Resend (C-721), refused if a newer message exists (E-721) · EM, AD, SA
```

## WF-77 · Message template lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Approved" as st1
    state "Rejected" as st2
    state "Pending" as st3
    state "On" as st4
    state "Off" as st5
    [*] --> st3 : Save text (C-804) · AD, SA
    st1 --> st3 : Save text (C-804) · AD, SA
    st2 --> st3 : Save text (C-804) · AD, SA
    st3 --> st1 : Provider decision, refreshed by test connection · WA, SA
    st3 --> st2 : Provider decision, refreshed by test connection · WA, SA
    st4 --> st5 : Switch off (C-805) · AD, SA
    st5 --> st4 : Switch on · AD, SA
```

## WF-78 · Monthly salary statement lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Open" as st1
    state "Paid" as st2
    [*] --> st1 : Current month and any earlier unmarked month · SYS
    st1 --> st2 : Mark paid (C-780), no box movement · AD, SA
    st2 --> st1 : Unmark with reason (C-781) · AD, SA
```

## WF-79 · Commission and henna share line lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Calculated" as st1
    state "Recalculated" as st2
    state "Zeroed" as st3
    state "Adjustment line in current month" as st4
    [*] --> st1 : Event booking confirmed by EM (rate on that day), henna day total reaches threshold · SYS
    st1 --> st2 : Final price edited, henna saved, edited or cancelled the same day · SYS
    st1 --> st3 : Booking cancelled · SYS
    st2 --> st3 : Booking cancelled · SYS
    st4 --> st3 : Booking cancelled · SYS
    st1 --> st4 : The line's month statement is Paid · SYS
    st2 --> st4 : The line's month statement is Paid · SYS
```

## WF-80 · User account lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Must change password" as st1
    state "Active" as st2
    state "Locked" as st3
    state "Must change" as st4
    state "Disabled" as st5
    [*] --> st1 : Created, N-30 · AD, SA
    st1 --> st2 : New password · User
    st2 --> st3 : 5 wrong attempts (E-952) · SYS
    st3 --> st2 : 15 minutes · SYS
    st2 --> st1 : Resend login (C-801) · AD, SA
    st2 --> st5 : Deactivate (E-803, E-804, E-805) · AD, SA
    st4 --> st5 : Deactivate (E-803, E-804, E-805) · AD, SA
    st5 --> st2 : Activate (C-802) · AD, SA
```

## WF-81 · Master record lifecycle (active, inactive, trash)

```mermaid
stateDiagram-v2
    direction LR
    state "Active" as st1
    state "Inactive" as st2
    state "In trash" as st3
    [*] --> st1 : Create or import · EM, AD, SA
    st1 --> st2 : Deactivate (used records cannot be deleted: E-351, E-501, E-651, E-807, branch E-806) · EM, AD, SA
    st2 --> st1 : Activate · EM, AD, SA
    st1 --> st3 : Delete (C-002) · EM, AD, SA (customer: AD only, A-08)
    st3 --> st1 : Restore (C-808, E-813 on clash) · AD, SA
```

## WF-82 · Review token and review lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Unused" as st1
    state "Used" as st2
    [*] --> st1 : Completion, N-12 · SYS
    st1 --> st2 : Submit (S-740), N-24 · CUS
```

## WF-83 · Website visibility of a catalogue element

```mermaid
stateDiagram-v2
    direction LR
    state "Hidden" as st1
    state "Visible" as st2
    [*] --> st1 : Created · EM, AD, SA
    st1 --> st2 : Switch on (E-001, E-506 if English name or photo missing) · EM, AD, SA
    st2 --> st1 : Switch off, or element Inactive or in trash · EM, AD, SA
```

## WF-84 · In-app notification lifecycle

```mermaid
stateDiagram-v2
    direction LR
    state "Unread" as st1
    state "Read" as st2
    state "Deleted" as st3
    [*] --> st1 : N-13..N-27, N-32 (app channel) · SYS
    st1 --> st2 : Open or mark all read · User
    st1 --> st3 : Daily clean-up job · SYS
    st2 --> st3 : Daily clean-up job · SYS
```

## WF-85 · Customer loyalty points balance and ledger

```mermaid
stateDiagram-v2
    direction LR
    state "Below minimum" as st1
    state "Redeemable" as st2
    [*] --> st1 : Customer created or imported with balance 0 (A-108) · EM, AD, SA
    st1 --> st2 : Points earned or returned bring the balance to the minimum in SET-07 · SYS
    st2 --> st1 : Points used, or a confirmed eligible payment cancelled (may go negative, W-127) · EM, AD, SA
    st1 --> st1 : Points earned, returned or deducted without reaching the minimum · SYS
    st2 --> st2 : Points earned, returned or used, balance stays at or above the minimum · EM, AD, SA
```

## WF-90 · Account provisioning and first login (replaces public sign-up)

```mermaid
flowchart TD
    start(["Start: admin creates the account (WF-42)"])
    subgraph L_AD["AD · Admin"]
        s1["1. Create account<br/>SET-02"]
    end
    subgraph L_SYS["SYS · System"]
        s2["2. Send N-30"]
    end
    subgraph L_User["User · Any internal user"]
        s3["3. Log in with temporary password<br/>AUTH-01"]
        s4["4. Set own password<br/>AUTH-03"]
    end
    finish(["End: the user has a personal password and lands on the home screen of the role (FSD 4.2)"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-91 · Login and session

```mermaid
flowchart TD
    start(["Start: opening the system without a session, or session expired"])
    subgraph L_User["User · Any internal user"]
        s1["1. Enter phone and password<br/>AUTH-01"]
        s4["4. Log out from the avatar menu<br/>CMP-01"]
    end
    subgraph L_SYS["SYS · System"]
        s2["2. Check disabled, lock, credentials"]
        s3["3. Route to role home or previous screen<br/>DSH-01, DSH-02, WH-01"]
    end
    finish(["End: logged in to the role home (or back to the screen in use before expiry)"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-92 · Forgot password with WhatsApp OTP

```mermaid
flowchart TD
    start(["Start: 'Forgot password' on AUTH-01"])
    subgraph L_User["User · Any internal user"]
        s1["1. Enter phone, receive N-31<br/>AUTH-02"]
        s2["2. Enter code<br/>AUTH-02"]
        s3["3. Set new password<br/>AUTH-03"]
    end
    subgraph L_AD["AD · Admin"]
        s4["4. Resend login details if the code cannot arrive<br/>SET-01 no. 4"]
    end
    finish(["End: new password set and user logged in, or the user is sent to the admin when the code cannot arrive"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-93 · My account, change password, log out of all devices

```mermaid
flowchart TD
    start(["Start: avatar menu → My account AUTH-04"])
    subgraph L_User["User · Any internal user"]
        s1["1. Change password<br/>AUTH-04, AUTH-03"]
        s2["2. Log out of all devices<br/>AUTH-04"]
        s3["3. Log out<br/>CMP-01"]
    end
    finish(["End: profile photo or password changed, other sessions ended if chosen"])
    start --> s1 --> s2 --> s3 --> finish
```

## WF-94 · No internet, session expiry and concurrent editing

```mermaid
flowchart TD
    start(["Start: connection lost, session expired, or two people edit the same record"])
    subgraph L_User["User · Any internal user"]
        s1["1. Keep inputs while offline<br/>CMP-04"]
    end
    subgraph L_SYS["SYS · System"]
        s2["2. Reject stale save<br/>any form"]
        s3["3. Ignore duplicate money actions<br/>BKG-10, FIN-01, FIN-02"]
    end
    finish(["End: no data lost and no silent overwrite"])
    start --> s1 --> s2 --> s3 --> finish
```

## WF-95 · Payment outcomes (no payment gateway)

```mermaid
flowchart TD
    start(["Start: any money action: customer payment, security, fine, payable payment, refund, standalone movement"])
    subgraph L_EM["EM · Employee"]
        s1["1. Enter money details<br/>BKG-03..06, BKG-10, BKG-11, BKG-12, FIN-02, FIN-03, SUP-03"]
        s3["3. Correct by cancelling with reason, never deleting<br/>FIN-01, FIN-02"]
    end
    subgraph L_SYS["SYS · System"]
        s2["2. Validate and save once (a points payment deducts its points in the same save)"]
    end
    finish(["End: success, failure or cancel is always explicit, nothing is half-saved"])
    start --> s1 --> s2 --> s3 --> finish
```

## WF-96 · Notification dispatch: WhatsApp and in-app

```mermaid
flowchart TD
    start(["Start: any event listed in FSD §8"])
    subgraph L_SYS["SYS · System"]
        s1["1. Pick affected recipients and channel"]
        s2["2. Fill template, send, retry"]
        s3["3. Log every message<br/>MSG-01"]
    end
    subgraph L_EM["EM · Employee"]
        s4["4. Resend failures<br/>MSG-01"]
    end
    finish(["End: each recipient gets one message per event, failures surface to staff"])
    start --> s1 --> s2 --> s3 --> s4 --> finish
```

## WF-97 · Scheduled jobs

```mermaid
flowchart LR
    clock(["Clock"])
    j1["Morning summary<br/>Daily, SET-07 time"]
    o1(["N-13"])
    clock --> j1 --> o1
    j2["Event-day reminders<br/>Daily, SET-07 time"]
    o2(["N-08, N-09"])
    clock --> j2 --> o2
    j3["Overdue returns<br/>Daily, SET-07 time, day after event"]
    o3(["N-26"])
    clock --> j3 --> o3
    j4["48-hour checks<br/>Hourly"]
    o4(["N-19, N-20, N-21 (once each)"])
    clock --> j4 --> o4
    j5["WhatsApp retries<br/>Continuous"]
    o5(["Sent or Failed, N-22"])
    clock --> j5 --> o5
    j6["Backup<br/>Daily 02:00"]
    o6(["Backup file, N-32 on failure"])
    clock --> j6 --> o6
    j7["Notification clean-up<br/>Daily"]
    o7(["Deleted items older than 90 days"])
    clock --> j7 --> o7
    j8["Session expiry<br/>Continuous"]
    o8(["E-902 on next action"])
    clock --> j8 --> o8
```

## WF-98 · Photo and file upload

```mermaid
flowchart TD
    start(["Start: 'Camera', 'Gallery' or 'Upload' in any CMP-06 field (booking photos, warehouse tasks, shipments, catalogue, site content, avatar), or the Excel file in SET-08"])
    subgraph L_User["User · Any internal user"]
        s1["1. Add photos<br/>CMP-06 in BKG-03, WH-02, WH-03, WH-05, CAT-02, CAT-04, INV-02, INV-04, SET-12, AUTH-04"]
    end
    subgraph L_AD["AD · Admin"]
        s2["2. Upload Excel<br/>SET-08"]
    end
    finish(["End: files stored with the record, or a clear reason why not"])
    start --> s1 --> s2 --> finish
```

## WF-99 · Access control and data hiding by role

```mermaid
flowchart TD
    start(["Start: opening any screen, link or notification"])
    subgraph L_SYS["SYS · System"]
        s1["1. Check session and role<br/>all"]
        s2["2. Hide fields for WH and EM<br/>WH-01..06, CAL-01, COM-01"]
        s3["3. Reject forbidden or missing records<br/>all"]
    end
    finish(["End: each role sees only its screens and fields, warehouse staff never see customer data or money"])
    start --> s1 --> s2 --> s3 --> finish
```

## WF-101 · Admin (AD) and system admin (SA) navigation

```mermaid
flowchart LR
    login(["AUTH-01 Login"]) --> home["DSH-01 Dashboard"]
    m1["Dashboard"]
    home --> m1 --> t1["DSH-01 → BKG-01, BKG-02, BKG-07, FIN-01, FIN-04, INV-06, MSG-01, CAL-01"]
    m2["Bookings"]
    home --> m2 --> t2["BKG-01, BKG-02, ORG-02, DSH-02 and all booking windows BKG-03..17, ORG-01, DOC-01, DOC-02"]
    m3["Calendar"]
    home --> m3 --> t3["CAL-01, CAL-02"]
    m4["Customers, Freelancers"]
    home --> m4 --> t4["CUS-01..03, FRL-01..03"]
    m5["Finance"]
    home --> m5 --> t5["FIN-01..04"]
    m6["Stock"]
    home --> m6 --> t6["INV-01..06, WH-06"]
    m7["Suppliers and purchases"]
    home --> m7 --> t7["SUP-01..05"]
    m8["Catalogue"]
    home --> m8 --> t8["CAT-01..06"]
    m9["Reviews, Reports, Commissions, Message log"]
    home --> m9 --> t9["REV-01, REV-02, RPT-01..05, COM-01, COM-02, MSG-01"]
    m10["Settings"]
    home --> m10 --> t10["SET-01..10, SET-12, SET-11 for SA"]
    m11["Header"]
    home --> m11 --> t11["GEN-01, NTF-01, AUTH-04, log out"]
```

## WF-102 · Employee (EM) navigation

```mermaid
flowchart LR
    login(["AUTH-01 Login"]) --> home["DSH-02 My day"]
    subgraph bar["Bottom bar"]
        b1["DSH-02 My day"]
        b2["BKG-01 Bookings"]
        b3["+ BKG-02 New booking"]
        b4["CAL-01 Calendar"]
        b5["More"]
    end
    home --> bar
    b2 --> bk["BKG-07 Booking details<br/>BKG-03..17, ORG-01, DOC-01, DOC-02"]
    b2 --> rp["RPT-02 Day report<br/>RPT-03 Period report"]
    b2 --> org["ORG-02 Issue arrangements"]
    b3 --> forms["BKG-03 Event · BKG-04 Henna<br/>BKG-05 Rental · BKG-06 Sale"]
    b4 --> cal2["CAL-02 Day panel"]
    b5 --> more["CUS-01..03 · FRL-01..03 · ORG-02<br/>FIN-01..04 · INV-01, INV-03, INV-05, INV-06<br/>SUP-01, SUP-04 · CAT-01, CAT-03, CAT-05<br/>REV-01 · RPT-01 · COM-01 own · MSG-01<br/>AUTH-04 · Log out"]
    home --> hdr["Header: GEN-01 search · NTF-01 · AUTH-04"]
    home --> rp
```

## WF-103 · Warehouse staff (WH) navigation

```mermaid
flowchart LR
    login(["AUTH-01 Login"]) --> home["WH-01 My tasks"]
    subgraph bar["Bottom bar"]
        b1["WH-01 My tasks"]
        b2["WH-04 Shipments"]
        b3["WH-06 Warehouse items"]
        b4["CAL-01 Calendar, own tasks only"]
        b5["AUTH-04 My account"]
    end
    home --> bar
    b1 --> p["WH-02 Prepare"]
    b1 --> r["WH-03 Return"]
    b2 --> s["WH-05 Receive shipment"]
    b4 --> c2["CAL-02 Day panel, own tasks only"]
    home --> n["Header: NTF-01 only, no search"]
```

## WF-104 · Website navigation (VIS and CUS)

```mermaid
flowchart LR
    addr(["Site address"]) --> w1["WEB-01 Home"]
    w1 <--> w2["WEB-02 Services"]
    w1 <--> w3["WEB-03 Packages"]
    w1 <--> w4["WEB-04 Kosha and decor"]
    w1 <--> w5["WEB-05 Products"]
    w1 <--> w7["WEB-07 Gallery"]
    w1 <--> w8["WEB-08 Branches and contact"]
    w2 & w3 & w4 & w5 & w1 --> w6["WEB-06 Item page"]
    w6 --> wa(["Branch WhatsApp with ready message"])
    w8 --> wa
    bad(["Unknown address"]) --> w10["WEB-10 Not found"] --> w1
    link(["N-12 review link"]) --> w9["WEB-09 Review page"]
    lang{{"Arabic / English switch on every page"}}
```
