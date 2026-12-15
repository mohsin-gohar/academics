# 10 — Finance and Payment Audit

## Root PHP

- **Invoice creation** (`createInvoice`/`generateInvoiceNumber`): server-side amount/title validation, student and fee-structure tenant checks, collision-safe invoice numbering guarded by a unique key.
- **Payment recording** (`recordPayment`, `includes/functions.php:1008`):
  - validates amount (2-decimal), date (not future), method alias whitelist, reference/notes length;
  - `SELECT … FOR UPDATE` on the invoice **inside** the transaction (previously a concurrency bug, now fixed);
  - sums existing payments, rejects overpayment, inserts payment, re-sums, marks invoice paid atomically;
  - `tests/concurrency_payment_test.php` (two parallel processes) → **4/4 PASS**.
- **UI pre-checks** (`fees/pay.php`) duplicate the checks for UX; the authoritative check is the locked helper.
- **LOW:** `getFeeSummary()`/`getStudentFeeSummary()` mutate invoice status (`overdue`) inside "getter" functions; benign but a side effect hidden in a read path.

## Laravel ERP

- **Invoice creation** (`FinanceDeskController::store`): `fees.manage` gate, tenant-scoped student resolution, server-generated invoice number.
- **Payment recording** (`storePayment`): `fees.manage`, validation, invoice fetched with `lockForUpdate()` inside `DB::transaction`, outstanding computed from DB sums, overpayment surfaces as a validation error, invoice marked paid on full settlement.
- **Payroll** (`Hr\PayrollController`): server-computed gross/tax/net from salary structures; period duplicate guard; mark-paid updates items transactionally. **LOW:** no row lock around the paid-state check.

## What does NOT exist

- **Refunds / reversals:** no refund, void-payment or credit-note workflow in either app (MISSING).
- **Payment gateway integration:** none; payments are manually recorded (by design).
- **Laravel fee structures UI:** model/migration only; invoice creation is ad hoc (owner decision from previous checkpoint still open).
- **Receipts:** no generated receipt document; invoice status only.
- **Financial audit trail:** activity logs record actions, but there is no immutable payment ledger or reconciliation report.

## Financial-integrity risks

| Severity | Risk |
|---|---|
| LOW | Payroll mark-paid race (two admins clicking simultaneously); no duplicate ledger rows, but state can be written twice. |
| LOW | No refund/reversal path means corrections require direct DB edits or deleting payments (no audit trail). |
| MEDIUM | Invoice status auto-marks `paid` when sum ≥ amount; if a payment is later deleted, the invoice can remain `paid` with a negative outstanding balance. No test covers payment deletion. |
| INFO | Decimal handling uses `float` in PHP for balances (rounding to 2 decimals); money as float is a long-term precision risk. DB columns are `DECIMAL`. |

## Decisions requiring the owner

1. Is ad-hoc invoicing sufficient, or is a fee-structure module required in Laravel?
2. Are refunds/reversals in scope?
3. Is a PDF receipt/invoice document required?
4. Should payment deletion be forbidden (recommended) or audited?

## Verdict

Core payment capture is **VERIFIED** in both apps (locking + server-side totals + concurrency test in root). The surrounding financial management (refunds, receipts, reconciliation, Laravel fee structures) is **PARTIAL/MISSING**.
