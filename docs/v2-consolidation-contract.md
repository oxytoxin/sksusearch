# V2 consolidation contract

This is the integration boundary for workstreams A–E. V1 remains the application, Jetstream remains the login, the existing homepage and requisitioner routes remain the employee entry point, and the three Filament panels are local to this repository.

## Shared application boundary

- `app/Models` is the single model set. Keep existing v1 relationships, audit fields, morph aliases (`dv`, `lr`, `to`) and media relationships. The three October 2026 petty-cash migrations run once and guard their source rows; a second run must fail rather than reapply a correction.
- `app/Enums`, `app/Data`, and the existing migrations are shared contracts. Add compatible value objects only when a payload crosses a boundary; do not duplicate v2 models or migrations.
- `AppServiceProvider` owns the shared morph map and unguarded model configuration. `AuthServiceProvider` owns authorization. New resources must use policies instead of position checks in views.
- `resources/views/shared` owns print and other cross-panel views. `resources/css/admin.css`, `vite.config.js`, Composer and npm lockfiles are the shared build boundary.
- Media stays on the configured v1 disks. A consolidation must preserve the rows and files reached by the keep-set; it must not silently move media to a new disk.

## Panels, routes and navigation

- The admin panel is `/admin` and is restricted to the v1 admin account.
- The employee panel is `/employee`, uses the v1 `web` guard and Jetstream login/logout, and accepts active employees. Its home is the existing v1 dashboard, not a second login or a v2 redirect.
- The cashier panel is `/cashier`, uses the same guard and login, and accepts only users with explicit cashier grants. Reporting does not grant posting, adjustment, cancellation or administration.
- The existing `/cashier/dashboard` route remains available until its replacement is tested. Navigation must use local named routes, never `APP_V1_URL`, `APP_V2_URL` or a hard-coded v2 origin.
- Workstreams own only their assigned resource folders and separate tests. Shared models, policies, providers, routes, navigation, views and services return through the integrator.

## Authorization contract

`employee` gates the employee panel. Cashier grants are `report`, `post`, `adjust`, `cancel` and `administer`, scoped by office and user in `config/cashier.php`. The opening date is intentionally unset until Finance certifies it; posting and cancellation stay denied while it is unset or invalid. Admin, employee, cashier and each resource policy must deny by default.

Registering a Notice of Cash Allocation (NCA) credits a bank account, so it needs `post`, not `administer`. A registered NCA cannot be edited. `administer` covers banks, bank accounts and check stubs.

Three groups can create and edit banks and bank accounts, through `BankPolicy`: the admin account, active employees whose office is in office group 4 (Cashier's Offices), and holders of `administer`. The `cashier.banks` gate covers the last two and opens the cashier panel to them, where they also see account balances. It gives no access to check ranges, NCAs, ledgers, adjustments or reports, and nobody can delete a bank or account.

Which people hold each grant still needs approval; `grants` stays empty until then.

## Payment contract

`DisbursementVoucherWorkflowService::makeChequeAda()` is the single posting entry point. It locks the voucher, bank account, check range and NCA as applicable, rejects duplicate serials and insufficient balances, creates one `IssuedPayment` plus its bank and NCA ledger entries, and records the actor. `cancelChequeAda()` is the only reversal entry point; it locks the matching open cashier payment, posts exactly one reversion for each affected ledger, restores balances, marks the payment cancelled and records the actor. It refuses a payment already added to a petty cash fund, because the fund would keep the money. A cancelled payment cannot replenish a fund, and a cancelled cash advance no longer needs liquidation. No workstream may write those tables directly for a cashier post or reversal.

`sinceOpening()` selects the cashier period, regardless of cancellation status. All three models require `created_at` and the business date (`issued_at` for payments, `transacted_at` for ledger entries) on or after the certified opening date in Manila. An unset, invalid or future opening date returns no rows. `IssuedPayment` also requires source `cashier` and `affects_balance = true`. Never replay retained evidence into the ledgers.

Keep a cancelled payment in the issue register with its original amount and `affects_balance` unchanged. Count it once in gross issuance by `issued_at`. Use `isIssued()` for currently active totals and `isCancelled()` for the cancellation breakdown. For cancellation activity by period use `cancelled_at`. Advice of Checks Issued and Cancelled and SLIIE need the cancelled rows.

For bank and NCA movement, sum signed `balance_change` by `transacted_at`. Keep both the debit and its reversion. A ₱100 issue in April cancelled in May contributes −₱100 in April and +₱100 in May, net zero across both months. Filtering out the original debit would overstate the balance.

Every payment must use an unexpired NCA where one applies, a voucher fund cluster enrolled to the bank account, and a check or ADA mode of payment. Checks take the next number from the account's registered range. Ledger entries must be dated from the opening date through today.

An account number is unique within its bank, and each account needs at least one fund cluster group. Enrollment is by group (`bank_account_fund_cluster_group`). A database index enforces the first rule. Every form that edits a bank account must enforce the second. No form may edit `balance`; only a ledger posting changes it.

Workstream D owns `cashierActions()` in `OfficeDashboardActions`, the screen that issues and cancels payments. Changes to the rest of that trait go through the integrator, because voucher, signatory and OIC pages share it.

Certified opening balances belong to the cutover step, which the integrator owns. The step runs once, after Finance certifies the figures, and writes `beginning_balance` entries dated on the opening date. No cashier screen may post `beginning_balance`, and direct adjustments must reject it. An opening NCA whose cash is already in the certified bank balance gets an NCA entry with no bank credit. `PostNoticeOfCashAllocationTransaction` cannot write that entry, because it copies its amount and date from a bank entry.

## Petty cash and cutover

The keep-set is every petty cash fund, every petty cash voucher, every fund record, the union of petty-cash subtype-69 DVs and replenishment-linked DVs, all particulars and dependent users, campuses, clusters, workflow records, approvals, logs, attachments, scans and media. The three fund balances are not automatically overwritten: fund 3's ₱975 discrepancy remains a Finance review item, including the custodian records for vouchers 445 and 500. The replenishment path calculates each line from one locked fund balance, not `latest()->first()` between same-timestamp particulars, and rejects a reused DV.

Run `docs/cashier-inventory.sql` against an untouched sanitized copy with `@opening` set to the certified date. It is read-only and produces retained, review and prune candidates. Do not delete, truncate, replay or establish opening balances from it. Finance must approve the keep/prune list, opening figures, next check numbers and BAGC resolution before writers switch.

The admin panel cannot delete a petty cash fund, even one with no entries.

Do not copy v2's activity design attachments (IDs 5, 6, 27, 28 and 29); they are test data. Their downloads show "This file is missing from storage." This does not cover travel order or other attachments.

Redirect v2's `/activity-designs`, `/submitted-activity-designs`, `/signatory-activity-designs` and `/signed-activity-designs` to the same paths under `/employee`. Record IDs and the `/create`, `/{id}` and `/{id}/edit` suffixes are unchanged.

Redirect v2's voucher links to these routes:

- `/disbursement-vouchers` to `requisitioner.disbursement-vouchers.index`
- `/disbursement-vouchers/create?voucher_subtype_id=X` to `requisitioner.disbursement-vouchers.create` with subtype `X`
- `/disbursement-vouchers/{id}/print` to `disbursement-vouchers.show`

The MySQL 8 rehearsal must include one admin delete, which reads `information_schema.columns`, and the five cashier reports.
