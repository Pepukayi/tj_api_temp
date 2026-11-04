# Trojan tj_api — Combined Stage 2.1–2.5 Integration Patch

Generated against the uploaded 2026-11-04 tj_api snapshot. The ZIP contains **only changed/new files**, not your `.env`, `.git`, or vendor dependencies. It incorporates the earlier Stage 2.1 patch and Stages 2.2–2.5 in one installation.

## Scope

| Module | Planned endpoints | Main code |
|---|---:|---|
| 2.1 Accounting Foundation | 17 | 5 models, 5 controllers, migration |
| 2.2 Chart of Accounts | 16 | Controller, 5 models, migration |
| 2.3 General Ledger | 18 | Controller, posting service, 4 models, migration |
| 2.4 Inventory Accounting | 15 | Controller, 3 models, migration |
| 2.5 Tax Invoice Compliance | 15 | Controller, 4 models, PDF view, migration |
| **Total** | **81** | |

## Pre-install safety

1. Verify local branch and commit all your ongoing changes; make a new branch: `git switch -c feature/stage2-accounting`.
2. Back up your **PostgreSQL** database. Do not test migrations on production first.
3. Compare incoming `routes/api.php`, `app/Enums/PermissionName.php`, and `database/seeders/RbacSeeder.php` with any recent changes. These are full-file replacements based on the 2026-11-04 snapshot and may overwrite edits made afterward.
4. Extract this ZIP to the project root, preserving directories, *after* reviewing the diff.
5. Use your existing `DB_CONNECTION=pgsql` and `DB_SCHEMA=tj_api`. The new models use unqualified tables and rely on the PostgreSQL `search_path`. Verify permissions to create tables inside this schema.

## Validate and migrate

```powershell
php -l routes/api.php
php artisan route:list --path=api
php artisan migrate:status
php artisan migrate --pretend
php artisan migrate
php artisan db:seed --class=RbacSeeder
php artisan test --filter=AccountingFoundationTest
php artisan test --filter=AccountingStage2IntegrationTest
```

Run PHPUnit only against an isolated **testing** database with matching schema/search_path. The existing project's phpunit.xml forces SQLite in memory; parts of the original tj_api migrations/models reference a PostgreSQL-specific `tj_api` schema. Adjust test DB settings to a disposable PostgreSQL database before running the suite. Never run RefreshDatabase against real data.

## Functional/financial constraints (review before production)

- Financial postings are double-entry and use open accounting periods; changing or deleting posted journals is blocked. Approval by the creator is blocked. Reversals post as new balanced journals in a supplied open period.
- An inventory accounting posting accepts an **existing `fact_inventory_movement` ID**, not the raw goods receipt or stock-transfer ID. It creates a GL journal from the stored movement quantity and unit cost and requires a company-specific mapping. **This is a movement-historical-cost posting**, not an audited FIFO or weighted-average inventory valuation. Review movement type, ownership, costing and duplicate logic against actual business data; the current `FactInventoryMovement` has no company ID.
- Inventory variance reports list records, but there is no automated physical-stock reconciliation creator endpoint. Marking a variance resolved does not mutate the stock ledger.
- Tax invoice creation uses explicitly supplied and snapshotted customer/line/tax fields. It does not automatically reproduce all sales-header lines. Issuance allocates invoice numbers transactionally; issued documents are immutable through this API. Credit/debit notes are **draft records**, not complete issued/compliant adjustment documents; implement numbering, VAT reconciliation, approval, posting and PDF issuance before production use.
- VAT amounts are provided and reconciled to line totals; they are not automatically calculated from up-to-date SARS tax codes. Company and customer identifiers/addresses must be completed before any live tax-compliance sign-off. The generated PDF is a technical template, not a legal certification.
- Account/report access is permission-gated, but list/report endpoints should also be scoped to company-level authorization before multi-company deployment. `accounting_audit_events` is a shared audit table with no company_id.
- Existing project stock, sales and tax behavior is left unchanged by this patch; automated hooks from inventory/checkout to GL are not enabled.
- The initial package includes routes and baseline feature tests. All amounts and postings require accountant review and integrated PostgreSQL testing before real transactions.

## Checks performed in build environment

- `php -l` on every PHP patch file.
- Static checks: declared controllers, route counts, route collisions, balanced source class and file references, migration order, package contents.
- **Not executed:** Laravel runtime, DB migrations, PHPUnit, Postman, or PDF rendering. Composer vendor packages and test PostgreSQL service are not present in the sandbox.
