START TRANSACTION READ ONLY;
SET @opening = COALESCE(@opening, CURRENT_DATE);

SELECT migration, COUNT(*) AS applications FROM migrations
WHERE migration LIKE '2026_10_%petty_cash%' GROUP BY migration ORDER BY migration;

SELECT id, petty_cash_fund_id, recordable_type, recordable_id, amount, running_balance
FROM petty_cash_fund_records WHERE id IN (884, 890, 896, 917, 919, 946, 974) ORDER BY id;

WITH ledger AS (
    SELECT id, petty_cash_fund_id, running_balance - SUM(CASE WHEN type IN (1,3) THEN amount ELSE -amount END)
        OVER (PARTITION BY petty_cash_fund_id ORDER BY id) AS difference
    FROM petty_cash_fund_records
)
SELECT petty_cash_fund_id, MIN(id) AS first_id, MAX(id) AS last_id, difference, COUNT(*) AS entries
FROM ledger GROUP BY petty_cash_fund_id, difference ORDER BY petty_cash_fund_id, first_id;

SELECT r.id AS unresolved_entry FROM petty_cash_fund_records r
LEFT JOIN petty_cash_funds f ON f.id = r.petty_cash_fund_id
LEFT JOIN disbursement_vouchers d ON r.recordable_id = d.id AND r.recordable_type = 'dv' AND r.type = 1
LEFT JOIN petty_cash_vouchers p ON r.recordable_id = p.id AND r.recordable_type = 'App\\Models\\PettyCashVoucher'
    AND r.type IN (2,3,4) AND p.petty_cash_fund_id = r.petty_cash_fund_id
WHERE f.id IS NULL OR (d.id IS NULL AND p.id IS NULL) ORDER BY r.id;

WITH dv AS (
    SELECT * FROM disbursement_vouchers WHERE voucher_subtype_id = 69 OR id IN (
        SELECT recordable_id FROM petty_cash_fund_records WHERE type = 1
        AND recordable_type IN ('dv', 'App\\Models\\DisbursementVoucher')
    )
), payments AS (
    SELECT * FROM issued_payments WHERE disbursement_voucher_id IN (SELECT id FROM dv)
), bank_entries AS (
    SELECT id FROM bank_account_transactions WHERE id IN (SELECT bank_account_transaction_id FROM payments)
        OR (source_type = 'App\\Models\\IssuedPayment' AND source_id IN (SELECT id FROM payments))
), reminders AS (
    SELECT id FROM ca_reminder_steps WHERE disbursement_voucher_id IN (SELECT id FROM dv)
), batches AS (
    SELECT * FROM batch_transmittal_items WHERE disbursement_voucher_id IN (SELECT id FROM dv)
), people AS (
    SELECT custodian_id AS id FROM petty_cash_funds UNION SELECT custodian_id FROM petty_cash_vouchers
    UNION SELECT requisitioner_id FROM petty_cash_vouchers UNION SELECT signatory_id FROM petty_cash_vouchers
    UNION SELECT user_id FROM dv UNION SELECT signatory_id FROM dv
    UNION SELECT posted_by_id FROM payments UNION SELECT issued_by_id FROM payments UNION SELECT cancelled_by_id FROM payments
), subjects AS (
    SELECT 'dv' AS kind, id FROM dv UNION ALL SELECT 'App\\Models\\DisbursementVoucher', id FROM dv
    UNION ALL SELECT 'App\\Models\\PettyCashVoucher', id FROM petty_cash_vouchers
    UNION ALL SELECT 'App\\Models\\PettyCashFund', id FROM petty_cash_funds
    UNION ALL SELECT 'App\\Models\\PettyCashFundRecord', id FROM petty_cash_fund_records
    UNION ALL SELECT 'App\\Models\\IssuedPayment', id FROM payments
    UNION ALL SELECT 'App\\Models\\CaReminderStep', id FROM reminders
    UNION ALL SELECT 'App\\Models\\TravelOrder', travel_order_id FROM dv
    UNION ALL SELECT 'to', travel_order_id FROM dv
    UNION ALL SELECT 'App\\Models\\ActivityDesign', activity_design_id FROM dv
), retained AS (
    SELECT 'petty_cash_funds' AS entity, id FROM petty_cash_funds
    UNION ALL SELECT 'petty_cash_vouchers', id FROM petty_cash_vouchers
    UNION ALL SELECT 'petty_cash_fund_records', id FROM petty_cash_fund_records
    UNION ALL SELECT 'disbursement_vouchers', id FROM dv
    UNION ALL SELECT 'disbursement_voucher_particulars', id FROM disbursement_voucher_particulars WHERE disbursement_voucher_id IN (SELECT id FROM dv)
    UNION ALL SELECT 'disbursement_voucher_uacs_allocations', id FROM disbursement_voucher_uacs_allocations WHERE disbursement_voucher_id IN (SELECT id FROM dv)
    UNION ALL SELECT 'dv_adjustments', id FROM dv_adjustments WHERE disbursement_voucher_id IN (SELECT id FROM dv)
    UNION ALL SELECT 'liquidation_reports', id FROM liquidation_reports WHERE disbursement_voucher_id IN (SELECT id FROM dv)
    UNION ALL SELECT 'travel_completed_certificates', id FROM travel_completed_certificates WHERE disbursement_voucher_id IN (SELECT id FROM dv)
    UNION ALL SELECT 'ca_reminder_steps', id FROM reminders
    UNION ALL SELECT 'ca_reminder_step_histories', id FROM ca_reminder_step_histories WHERE ca_reminder_step_id IN (SELECT id FROM reminders)
    UNION ALL SELECT 'batch_transmittal_items', id FROM batches
    UNION ALL SELECT 'batch_transmittals', batch_transmittal_id FROM batches
    UNION ALL SELECT 'users', id FROM people
    UNION ALL SELECT 'employee_information', id FROM employee_information WHERE user_id IN (SELECT id FROM people)
    UNION ALL SELECT 'campuses', campus_id FROM petty_cash_funds
    UNION ALL SELECT 'fund_clusters', fund_cluster_id FROM petty_cash_vouchers
    UNION ALL SELECT 'fund_clusters', fund_cluster_id FROM dv
    UNION ALL SELECT 'voucher_sub_types', voucher_subtype_id FROM dv
    UNION ALL SELECT 'disbursement_voucher_steps', current_step_id FROM dv
    UNION ALL SELECT 'disbursement_voucher_steps', previous_step_id FROM dv
    UNION ALL SELECT 'disbursement_voucher_steps', pending_return_step_id FROM dv
    UNION ALL SELECT 'travel_orders', travel_order_id FROM dv
    UNION ALL SELECT 'activity_designs', activity_design_id FROM dv
    UNION ALL SELECT 'issued_payments', id FROM payments
    UNION ALL SELECT 'bank_accounts', bank_account_id FROM payments
    UNION ALL SELECT 'bank_accounts', bank_account_id FROM dv
    UNION ALL SELECT 'check_stubs', check_stub_id FROM payments
    UNION ALL SELECT 'notice_of_cash_allocations', notice_of_cash_allocation_id FROM payments
    UNION ALL SELECT 'bank_account_transactions', id FROM bank_entries
    UNION ALL SELECT 'notice_of_cash_allocation_transactions', id FROM notice_of_cash_allocation_transactions
        WHERE issued_payment_id IN (SELECT id FROM payments) OR bank_account_transaction_id IN (SELECT id FROM bank_entries)
    UNION ALL SELECT 'approvals', a.id FROM approvals a JOIN subjects s ON a.approvable_type = s.kind AND a.approvable_id = s.id
    UNION ALL SELECT 'activity_logs', a.id FROM activity_logs a JOIN subjects s ON a.loggable_type = s.kind AND a.loggable_id = s.id
    UNION ALL SELECT 'scanned_documents', a.id FROM scanned_documents a JOIN subjects s ON a.documentable_type = s.kind AND a.documentable_id = s.id
    UNION ALL SELECT 'attachments', a.id FROM attachments a JOIN subjects s ON a.attachable_type = s.kind AND a.attachable_id = s.id
    UNION ALL SELECT 'media', a.id FROM media a JOIN subjects s ON a.model_type = s.kind AND a.model_id = s.id
)
SELECT DISTINCT 'keep' AS disposition, entity, id FROM retained WHERE id IS NOT NULL
UNION ALL SELECT 'review-payment-fields', 'disbursement_vouchers', id FROM disbursement_vouchers
    WHERE cheque_number IS NOT NULL AND id NOT IN (SELECT id FROM dv)
UNION ALL SELECT 'review-archive', 'archived_cheques', id FROM archived_cheques
UNION ALL SELECT 'review-prune', 'issued_payments', id FROM issued_payments
    WHERE id NOT IN (SELECT id FROM payments) AND issued_at < @opening AND created_at < @opening
UNION ALL SELECT 'review-prune', 'bank_account_transactions', id FROM bank_account_transactions
    WHERE id NOT IN (SELECT id FROM bank_entries) AND transacted_at < @opening AND created_at < @opening
UNION ALL SELECT 'review-prune', 'notice_of_cash_allocation_transactions', id FROM notice_of_cash_allocation_transactions
    WHERE id NOT IN (SELECT id FROM retained WHERE entity = 'notice_of_cash_allocation_transactions') AND transacted_at < @opening AND created_at < @opening
ORDER BY disposition, entity, id;

ROLLBACK;
