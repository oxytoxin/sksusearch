# V2 consolidation contract

This is the integration boundary for workstreams A–E. V1 remains the application, Jetstream remains the login, `/requisitioner/dashboard` remains the employee entry point, and the two Filament panels are local to this repository.

## Shared application boundary

- `app/Models` is the single model set. Keep existing v1 relationships, audit fields, morph aliases (`dv`, `lr`, `to`) and media relationships. The three October 2026 petty-cash migrations run once and guard their source rows; a second run must fail rather than reapply a correction.
- `app/Enums`, `app/Data`, and the existing migrations are shared contracts. Add compatible value objects only when a payload crosses a boundary; do not duplicate v2 models or migrations.
- `AppServiceProvider` owns the shared morph map and unguarded model configuration. `AuthServiceProvider` owns authorization. New resources must use policies instead of position checks in views.
- `resources/views/shared` owns print and other cross-panel views. `resources/css/admin.css`, `vite.config.js`, Composer and npm lockfiles are the shared build boundary.
- Media stays on the configured v1 disks. A consolidation must preserve the rows and files reached by the keep-set; it must not silently move media to a new disk.

## Panels, routes and navigation

- The admin panel is `/admin` and is restricted to the v1 admin account.
- The main panel is `/requisitioner`. It holds the main dashboard, activity designs and the cashier pages, and uses the v1 `web` guard and Jetstream login/logout. Every signed-in user can enter it, so each page and resource must check its own permission. Reporting does not grant posting, adjustment, cancellation or administration.
- The dashboard also needs a contact number and a signature, but not active employment. Activity designs need an active employee, and cashier pages a cashier permission; neither needs a signature.
- The cashier `BankResource` and `BankAccountResource` refuse the admin account unless it has a cashier permission, because `BankPolicy` lets it manage banks in `/admin`.
- `MainNavigation` defines the main app's sidebar links. Pages still on `layouts.app` render the same Filament sidebar. Resources and pages in the panel add their own links.
- `/employee/...` and `/cashier/...` redirect to the same path under `/requisitioner`, except `/cashier/dashboard`.
- The existing `/cashier/dashboard` route remains available until its replacement is tested. Navigation must use local named routes, never `APP_V1_URL`, `APP_V2_URL` or a hard-coded v2 origin.
- Workstreams own only their assigned resource folders and separate tests. Shared models, policies, providers, routes, navigation, views and services return through the integrator.

## Authorization contract

`employee` gates activity designs. The cashier permissions are `report`, `post`, `adjust`, `cancel` and `administer`. Active employees whose office is in office group 4 (Cashier's Offices) hold all of them. `config/cashier.php` can grant one to a person in another office; `grants` is empty.

The opening date stays unset until Finance certifies it. Posting, adjustment and cancellation are denied while it is unset or invalid.

When `APP_ENV` is `local`, the opening date defaults to 2026-01-01 and the admin account holds every cashier permission, so the voucher flow simulator can record a check or ADA. The account still needs a balance, a check range for checks and an NCA for fund 101, as in production.

Registering a Notice of Cash Allocation (NCA) credits a bank account, so it needs `post`, not `administer`. A registered NCA cannot be edited. `administer` covers banks, bank accounts and check stubs.

Holders of `administer` and the admin account can create and edit banks and bank accounts, through `BankPolicy`. Nobody can delete either.

## Payment contract

`DisbursementVoucherWorkflowService::makeChequeAda()` is the single posting entry point. It locks the voucher, bank account, check range and NCA as applicable, rejects duplicate check numbers and insufficient balances, creates one `IssuedPayment` plus its bank and NCA ledger entries, and records the actor. `cancelChequeAda()` is the only reversal entry point; it locks the matching open cashier payment, posts exactly one reversion for each affected ledger, restores balances, marks the payment cancelled and records the actor. It refuses a payment already added to a petty cash fund, because the fund would keep the money. A cancelled payment cannot replenish a fund, and a cancelled cash advance no longer needs liquidation. No workstream may write those tables directly for a cashier post or reversal.

`sinceOpening()` selects the cashier period, regardless of cancellation status. All three models require `created_at` and the business date (`issued_at` for payments, `transacted_at` for ledger entries) on or after the certified opening date in Manila. An unset, invalid or future opening date returns no rows. `IssuedPayment` also requires source `cashier` and `affects_balance = true`. Never replay retained evidence into the ledgers.

Keep a cancelled payment in the issue register with its original amount and `affects_balance` unchanged. Count it once in gross issuance by `issued_at`. Use `isIssued()` for currently active totals and `isCancelled()` for the cancellation breakdown. For cancellation activity by period use `cancelled_at`. Advice of Checks Issued and Cancelled and SLIIE need the cancelled rows.

For bank and NCA movement, sum signed `balance_change` by `transacted_at`. Keep both the debit and its reversion. A ₱100 issue in April cancelled in May contributes −₱100 in April and +₱100 in May, net zero across both months. Filtering out the original debit would overstate the balance.

Every payment must use an unexpired NCA where one applies, a voucher fund cluster enrolled to the bank account, and a check or ADA mode of payment. Checks take the next number from the account's registered range. The cashier enters the ADA number, and several vouchers can share it; each keeps its own payment, ledger entries and cancellation. Ledger entries must be dated from the opening date through today.

The NCA balances of a fund 101 account add up to its bank balance. A direct adjustment on such an account must therefore name one of its NCAs, expired or not, and posts the same amount to both ledgers.

The names and titles printed on cashier reports come from `report_signatories`, which the admin edits on the Signature Sets page. Each signatory is an office and a position. The name is the active employee who holds that post, as a main position or a designation, or that employee's OIC or delegate for today. If several employees hold the post, the admin chooses one. Reprints of older reports use the current names.

An account number is unique within its bank, and each account needs at least one fund cluster group. Enrollment is by group (`bank_account_fund_cluster_group`). A database index enforces the first rule. Every form that edits a bank account must enforce the second. No form may edit `balance`; only a ledger posting changes it.

Workstream D owns `cashierActions()` in `OfficeDashboardActions`, the screen that issues and cancels payments. Changes to the rest of that trait go through the integrator, because voucher, signatory and OIC pages share it.

Certified opening balances belong to the cutover step, which the integrator owns. The step runs once, after Finance certifies the figures, and writes `beginning_balance` entries dated on the opening date. No cashier screen may post `beginning_balance`, and direct adjustments must reject it. An opening NCA whose cash is already in the certified bank balance gets an NCA entry with no bank credit. `PostNoticeOfCashAllocationTransaction` cannot write that entry, because it copies its amount and date from a bank entry.

## Petty cash and cutover

The keep-set is every petty cash fund, every petty cash voucher, every fund record, the union of petty-cash subtype-69 DVs and replenishment-linked DVs, all particulars and dependent users, campuses, clusters, workflow records, approvals, logs, attachments, scans and media. The three fund balances are not automatically overwritten: fund 3's ₱975 discrepancy remains a Finance review item, including the custodian records for vouchers 445 and 500. The replenishment path calculates each line from one locked fund balance, not `latest()->first()` between same-timestamp particulars, and rejects a reused DV.

Run `docs/cashier-inventory.sql` against an untouched sanitized copy with `@opening` set to the certified date. It is read-only and produces retained, review and prune candidates. Do not delete, truncate, replay or establish opening balances from it. Finance must approve the keep/prune list, opening figures, next check numbers and BAGC resolution before writers switch.

The admin panel cannot delete a petty cash fund, even one with no entries.

Do not copy v2's activity design attachments (IDs 5, 6, 27, 28 and 29); they are test data. Their downloads show "This file is missing from storage." This does not cover travel order or other attachments.

v2 was not really used in production, so its old links need no redirects.
