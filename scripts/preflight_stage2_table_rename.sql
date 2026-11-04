-- READ-ONLY preflight. Run in the SAME DB and schema/search_path as Laravel.
WITH mapping(old_name, new_name) AS (
  VALUES
    ('stage2_receivables', 'receivables'),
    ('stage2_customer_statements', 'customer_statements'),
    ('stage2_customer_allocations', 'customer_allocations'),
    ('stage2_payables', 'payables'),
    ('stage2_supplier_bills', 'supplier_bills'),
    ('stage2_supplier_payments', 'supplier_payments'),
    ('stage2_vat_codes', 'vat_codes'),
    ('stage2_vat_rates', 'vat_rates'),
    ('stage2_vat_transactions', 'vat_transactions'),
    ('stage2_vat_returns', 'vat_returns'),
    ('stage2_bank_accounts', 'bank_accounts'),
    ('stage2_bank_transactions', 'bank_transactions'),
    ('stage2_bank_reconciliations', 'bank_reconciliations'),
    ('stage2_cashbook', 'cashbook'),
    ('stage2_workshop_costs', 'workshop_costs'),
    ('stage2_workshop_jobs', 'workshop_jobs'),
    ('stage2_fixed_assets', 'fixed_assets'),
    ('stage2_depreciation', 'depreciation'),
    ('stage2_asset_disposals', 'asset_disposals'),
    ('stage2_cost_centres', 'cost_centres'),
    ('stage2_profit_centres', 'profit_centres'),
    ('stage2_year_end', 'year_end'),
    ('stage2_closing_entries', 'closing_entries'),
    ('stage2_opening_balances', 'opening_balances'),
    ('stage2_budgets', 'budgets'),
    ('stage2_forecasts', 'forecasts'),
    ('stage2_compliance_checks', 'compliance_checks'),
    ('stage2_tax_configurations', 'tax_configurations'),
    ('stage2_payroll_imports', 'payroll_imports'),
    ('stage2_payroll_journals', 'payroll_journals'),
    ('stage2_payroll_reconciliations', 'payroll_reconciliations'),
    ('stage2_accounting_settings', 'accounting_settings'),
    ('stage2_accounting_permissions', 'accounting_permissions'),
    ('stage2_accounting_locks', 'accounting_locks'),
    ('stage2_customer_contacts', 'customer_contacts'),
    ('stage2_customer_delivery_addresses', 'customer_delivery_addresses'),
    ('stage2_quotations', 'quotations'),
    ('stage2_customer_journeys', 'customer_journeys'),
    ('stage2_customer_interactions', 'customer_interactions'),
    ('stage2_invoices', 'invoices'),
    ('stage2_payment_allocations', 'payment_allocations'),
    ('stage2_payment_reconciliations', 'payment_reconciliations'),
    ('stage2_sales_orders', 'sales_orders')
)
SELECT current_database() AS db_name,
       current_schema() AS active_schema,
       m.old_name,
       m.new_name,
       to_regclass(format('%I.%I',current_schema(),m.old_name)) IS NOT NULL AS source_exists,
       to_regclass(format('%I.%I',current_schema(),m.new_name)) IS NOT NULL AS target_exists,
       CASE
         WHEN to_regclass(format('%I.%I',current_schema(),m.old_name)) IS NULL THEN 'MISSING SOURCE'
         WHEN to_regclass(format('%I.%I',current_schema(),m.new_name)) IS NOT NULL THEN 'TARGET COLLISION - STOP'
         ELSE 'READY TO RENAME'
       END AS migration_status
FROM mapping m
ORDER BY m.old_name;
