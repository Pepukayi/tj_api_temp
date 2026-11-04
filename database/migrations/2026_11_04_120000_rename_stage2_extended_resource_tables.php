<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Renames Stage 2 extended-resource tables, preserving their rows, IDs,
 * indexes, and existing foreign-key dependencies.
 *
 * IMPORTANT: Never silently combine two existing business tables. If the target
 * name is occupied, fail BEFORE making any changes; reconcile explicitly.
 */
return new class extends Migration
{
    private function mapping(): array
    {
        return [
            'stage2_receivables' => 'receivables',
            'stage2_customer_statements' => 'customer_statements',
            'stage2_customer_allocations' => 'customer_allocations',
            'stage2_payables' => 'payables',
            'stage2_supplier_bills' => 'supplier_bills',
            'stage2_supplier_payments' => 'supplier_payments',
            'stage2_vat_codes' => 'vat_codes',
            'stage2_vat_rates' => 'vat_rates',
            'stage2_vat_transactions' => 'vat_transactions',
            'stage2_vat_returns' => 'vat_returns',
            'stage2_bank_accounts' => 'bank_accounts',
            'stage2_bank_transactions' => 'bank_transactions',
            'stage2_bank_reconciliations' => 'bank_reconciliations',
            'stage2_cashbook' => 'cashbook',
            'stage2_workshop_costs' => 'workshop_costs',
            'stage2_workshop_jobs' => 'workshop_jobs',
            'stage2_fixed_assets' => 'fixed_assets',
            'stage2_depreciation' => 'depreciation',
            'stage2_asset_disposals' => 'asset_disposals',
            'stage2_cost_centres' => 'cost_centres',
            'stage2_profit_centres' => 'profit_centres',
            'stage2_year_end' => 'year_end',
            'stage2_closing_entries' => 'closing_entries',
            'stage2_opening_balances' => 'opening_balances',
            'stage2_budgets' => 'budgets',
            'stage2_forecasts' => 'forecasts',
            'stage2_compliance_checks' => 'compliance_checks',
            'stage2_tax_configurations' => 'tax_configurations',
            'stage2_payroll_imports' => 'payroll_imports',
            'stage2_payroll_journals' => 'payroll_journals',
            'stage2_payroll_reconciliations' => 'payroll_reconciliations',
            'stage2_accounting_settings' => 'accounting_settings',
            'stage2_accounting_permissions' => 'accounting_permissions',
            'stage2_accounting_locks' => 'accounting_locks',
            'stage2_customer_contacts' => 'customer_contacts',
            'stage2_customer_delivery_addresses' => 'customer_delivery_addresses',
            'stage2_quotations' => 'quotations',
            'stage2_customer_journeys' => 'customer_journeys',
            'stage2_customer_interactions' => 'customer_interactions',
            'stage2_invoices' => 'invoices',
            'stage2_payment_allocations' => 'payment_allocations',
            'stage2_payment_reconciliations' => 'payment_reconciliations',
            'stage2_sales_orders' => 'sales_orders',
        ];
    }

    public function up(): void
    {
        $this->renameTables($this->mapping());
    }

    public function down(): void
    {
        $this->renameTables(array_flip($this->mapping()));
    }

    private function renameTables(array $mapping): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Stage 2 rename requires PostgreSQL.');
        }

        // Preflight every table first, before issuing any ALTER TABLE statements.
        // Strictly require all 43 originals because config will point to all targets.
        foreach ($mapping as $source => $target) {
            $sourceExists = Schema::hasTable($source);
            $targetExists = Schema::hasTable($target);

            if (!$sourceExists) {
                throw new RuntimeException("Required source table '{$source}' is missing. Verify Stage 2 migrations have run and the PostgreSQL search_path is correct.");
            }
            if ($targetExists) {
                throw new RuntimeException("Cannot rename '{$source}' to '{$target}': target already exists. Review both schemas and their data; do not auto-merge.");
            }
        }

        // Laravel PostgreSQL schema builder quotes and applies configured schema/search_path.
        // PostgreSQL retains table data, indexes and FK references after a rename.
        foreach ($mapping as $source => $target) {
            Schema::rename($source, $target);
        }
    }
};
