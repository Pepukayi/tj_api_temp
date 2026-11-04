# Trojan Stage 2 extended-table rename — schema comparison

Source: `columns_202611040907.csv` and detailed schema `_SELECT_c_relname_AS_table_name_SELECT_jsonb_agg_jsonb_build_obj_202611040914.csv` (snapshot dated 2026-11-04). Original Stage 2.1–2.30 combined code ZIP also inspected.

- Existing tables in supplied snapshot: **48**.
- Existing tables named `stage2_*` in snapshot: **0**. The snapshot predates Stage 2 deployment.
- Extended resource tables in Stage 2 migrations/config: **43**.
- Exact collisions of their proposed unprefixed names in supplied snapshot: **0**.
- Files needing source edits for the rename: **`config/stage2.php` and a new Laravel migration**. Existing four creation migrations are deliberately NOT modified; their history must be retained.
- Additional hardcoded `stage2_` table-name references in generated application source: **none found** outside the four original creation migrations and config.

## Business overlap is not the same as a table-name collision

The original database already has `fact_sales_header` / `fact_sales_line` (invoice/sales history), `fact_payment`, `purchase_orders` / `purchase_order_lines`, `fact_purchase_header`, `dim_customer`, and `dim_supplier`. Some new tables represent related workflows (`invoices`, `sales_orders`, `payment_allocations`, `receivables`, `supplier_bills`, `customer_contacts`). They are **not schema-equivalent** and should NOT be combined via column-name matching or row-copying.

For example, `fact_sales_header` carries `invoice_code`, `invoice_number`, `invoice_date`, and 18,4 monetary fields, while the new `invoices` table has `company_financial_profile_id`, `code`, `document_date`, 18,2 `amount`, and workflow metadata. The two do not have a proven one-to-one identity mapping. Likewise, `purchase_orders` has its own approval and totals columns, while new `sales_orders` are customer-facing. Merging these without a designed backfill would misrepresent transactions.

This patch therefore **renames** the 43 created Stage 2 tables, preserves existing records/keys, and **does not delete or merge** Stage 1 tables. Existing reporting/synchronization and GL posting should be separately reconciled by business keys to prevent duplicate financial postings. The CSV provides a per-table action inventory.

## Installation and safety

1. Back up your real PostgreSQL database and verify a restore path. Commit the code first.
2. Apply the ZIP to `C:\Users\flare\Documents\GitHub\tj_api` after review; it only replaces `config/stage2.php` and adds a migration and support files.
3. Run `scripts/preflight_stage2_table_rename.sql` connected to the **same database/schema** as Laravel. Every source must exist and every target must be absent.
4. Confirm your search_path resolves `tj_api`. Check with `SELECT current_database(), current_schema(), current_setting('search_path');` and compare to Laravel `.env`/config.
5. Run `php artisan migrate:status`, `php artisan migrate --pretend`, then `php artisan migrate` with a migration-authorized user. Do not run `migrate:fresh` or reset existing data.
6. Run `php artisan optimize:clear`, `php artisan route:list --path=api`, and execute read-only API checks first.
7. Do not change the four previously applied Stage 2 CREATE TABLE migrations. Editing applied files won't rename tables and can break fresh installations.

**Migration behavior:** The new migration performs a full preflight before issuing any rename; if any source is missing or any destination exists, it fails with an explanatory error and does not try to merge unlike business tables. PostgreSQL migrations are transactional under standard Laravel operation. PostgreSQL table rename preserves data and foreign key references. Rollback reverses the names only if all targets are available. Index/constraint names may retain `stage2_` textual prefixes, which is cosmetic and can be cleaned separately after inspecting all names and dependent systems.

**Not executed:** Live schema verification, migration on your actual PostgreSQL server, and API runtime tests cannot be proven from the CSV snapshot alone. The snapshot does not prove the current contents of your live database or any new tables created after export.
