# Trojan Stage 2.1–2.30: combined integration candidate

**Scope:** Stage 2.1–2.5 original accounting implementation + Stage 2.6–2.30 persistence, permissions and API routes.

## Strong warning: not production-complete finance software

This package covers the route groups, authentication/RBAC, company-scoped CRUD and typed database records of the additional 25 modules. Complex financial workflows (payable postings, reconciliation, cash-flow mapping, VAT returns, statutory income tax, depreciation calculations, payroll import matching, customer statement generation, invoice delivery, sales-order fulfilment) **are not financially implemented**. Such endpoints return HTTP 501 and **do not mutate data**, to prevent false financial results. Certain read-only reports also return 501 until the data integration exists. Balance-sheet/P&L/cash-flow routes produce **ledger extracts** labeled as such, not compliant financial statements. This is safer than fabricated financial postings. Do not claim 2.6–2.30 completed or production verified.

## Installation

1. Work from a clean feature branch based on `tj_api.20261104.zip`. Back up the PostgreSQL database.
2. Compare `routes/api.php`, `PermissionName.php`, `RbacSeeder.php` with local project changes. Extract archive preserving paths.
3. Ensure `DB_CONNECTION=pgsql` and PostgreSQL search_path resolves `tj_api` correctly; new Stage 2 models/migrations use unqualified names.
4. `composer install`, `php artisan optimize:clear`, `php artisan route:list --path=api`.
5. `php artisan migrate --pretend`, then run `php artisan migrate` **only on an isolated test database first**.
6. `php artisan db:seed --class=RbacSeeder` and run all regression tests.
7. `php artisan test --filter=Stage2ExtendedAccessTest` plus preexisting Stage 2 tests, after configuring isolated PostgreSQL database.

## Data security and known issues

- Each persisted Stage 2.6–2.30 table requires `company_financial_profile_id`; endpoints additionally require finance or system-admin role. **This does not provide true per-company membership authorization**; implement company-user assignments before serving multiple unrelated legal entities.
- These 25 new modules have reusable typed records (`code`, `name`, `amount`, `currency`, status, domain fields, JSON metadata). This is an initial schema, not the final domain-specific relational schema for every business workflow.
- Source endpoints `/api/payments` from Stage 1 and `/api/credit-notes` from Stage 2.5 are preserved. Stage 2.29 adds only credit-note workflow actions.
- All `stage2.{N}.view`/`stage2.{N}.manage` permissions are provisioned to finance/system-admin through the existing RBAC seeder.
- Stage 2.1–2.5 known limitations are separately documented in `STAGE_2_ALL_README.md`.
- Static PHP lint and route collision review do not replace Laravel boot, database migration, business accounting validation, security tests or end-to-end tests.

## Additional endpoints and detailed readiness

See `STAGE_2_EXTENDED_ENDPOINTS.csv`. `STAGE_2_VERIFICATION_EXTENDED.md` includes static check results.
