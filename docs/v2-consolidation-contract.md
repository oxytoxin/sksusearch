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

## Payment contract

`DisbursementVoucherWorkflowService::makeChequeAda()` is the single posting entry point. It locks the voucher, bank account, check range and NCA as applicable, rejects duplicate serials and insufficient balances, creates one `IssuedPayment` plus its bank and NCA ledger entries, and records the actor. `cancelChequeAda()` is the only reversal entry point; it locks the matching open cashier payment, posts exactly one reversion for each affected ledger, restores balances, marks the payment cancelled and records the actor. No workstream may write those tables directly for a cashier post or reversal.

`IssuedPayment::sinceOpening()`, `BankAccountTransaction::sinceOpening()` and `NoticeOfCashAllocationTransaction::sinceOpening()` are the report boundary. They exclude retained pre-launch evidence, legacy sources, cancelled balance effects and rows before the certified opening date. Historical rows must remain available for retention and audit but must not enter new cashier totals.

## Petty cash and cutover

The keep-set is every petty cash fund, every petty cash voucher, every fund record, the union of petty-cash subtype-69 DVs and replenishment-linked DVs, all particulars and dependent users, campuses, clusters, workflow records, approvals, logs, attachments, scans and media. The three fund balances are not automatically overwritten: fund 3's ₱975 discrepancy remains a Finance review item, including the custodian records for vouchers 445 and 500. The replenishment path calculates each line from one locked fund balance, not `latest()->first()` between same-timestamp particulars, and rejects a reused DV.

Run `docs/cashier-inventory.sql` against an untouched sanitized copy with `@opening` set to the certified date. It is read-only and produces retained, review and prune candidates. Do not delete, truncate, replay or establish opening balances from it. Finance must approve the keep/prune list, opening figures, next check numbers and BAGC resolution before writers switch.
