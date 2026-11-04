# Stage 2.1 — Accounting Foundation patch for tj_api

## Contents

Adds 17 routes, 5 Eloquent models, 5 API controllers plus an authorization base controller, 1 migration, 3 permissions, and feature tests.
Existing files modified: `routes/api.php`, `app/Enums/PermissionName.php`, `database/seeders/RbacSeeder.php`.

## Applying safely

1. **Commit your local changes**, or create a backup branch. This patch modifies three existing files and should not overwrite later work blindly.
2. Extract this ZIP into your `C:\Users\flare\Documents\GitHub\tj_api` project root, preserving paths.
3. Review `git diff` and check your PostgreSQL `DB_SCHEMA` search path. Tables use unqualified migration names and `accounting_*` model tables; the existing app uses `tj_api` as its default schema.
4. Run `php artisan migrate`, `php artisan db:seed --class=RbacSeeder`, `php artisan route:list --path=api`, and then `php artisan test --filter=AccountingFoundationTest`.
5. Verify with Postman and commit/push only after tests pass.

### Cautions

- New tables are `accounting_currencies`, `company_financial_profiles`, `financial_years`, `accounting_periods`, and `accounting_preferences`.
- Model table names are unqualified and depend on `DB_SCHEMA=tj_api` / PostgreSQL search path. This differs from some older hard-coded `tj_api.*` models.
- `RefreshDatabase` tests require a dedicated **test database** with the correct schema and migration configuration. Do not run tests against production or a database containing live records.
- The APIs are authenticated with `auth:sanctum`; permission checks use Spatie.
- `GET /api/accounting-preferences?company_financial_profile_id=1` and `PUT /api/accounting-preferences` with company ID in JSON are company-scoped.
- No accounting GL postings are created in 2.1. Reconciliation and posting period restrictions must be enforced when the Stage 2.3 posting service is built.
- Calendar/date overlap checks are performed in Laravel; for concurrent year creation, additional DB-level exclusion constraints may be desirable.
