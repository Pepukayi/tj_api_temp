<?php

namespace Tests\Feature;

use App\Enums\PermissionName;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AccountingFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['accounting.foundation.view', 'accounting.foundation.manage', 'accounting.period.manage'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
    }

    private function actor(array $permissions): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo($permissions);
        return $user;
    }

    public function test_guest_cannot_read_currencies(): void
    {
        $this->getJson('/api/currencies')->assertUnauthorized();
    }

    public function test_authenticated_user_without_permission_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/api/currencies')->assertForbidden();
    }

    public function test_finance_flow_create_year_period_open_and_close(): void
    {
        $this->actingAs($this->actor(['accounting.foundation.view', 'accounting.foundation.manage', 'accounting.period.manage']));
        $this->postJson('/api/currencies', ['code' => 'ZAR', 'name' => 'South African Rand'])->assertCreated();
        $profile = $this->postJson('/api/company-financial-profiles', [
            'company_code' => 'TROJAN', 'company_name' => 'Trojan Trading', 'base_currency_code' => 'ZAR',
        ])->assertCreated()->json('id');
        $year = $this->postJson('/api/financial-years', [
            'company_financial_profile_id' => $profile, 'code' => 'FY27',
            'start_date' => '2026-07-01', 'end_date' => '2027-06-30',
        ])->assertCreated()->json('id');
        $period = $this->postJson('/api/accounting-periods', [
            'financial_year_id' => $year, 'name' => 'July', 'period_number' => 1,
            'start_date' => '2026-07-01', 'end_date' => '2026-07-31',
        ])->assertCreated()->json('id');
        $this->postJson("/api/accounting-periods/{$period}/open")->assertOk()->assertJsonPath('status', 'open');
        $this->postJson("/api/accounting-periods/{$period}/close")->assertOk()->assertJsonPath('status', 'closed');
        $this->postJson('/api/accounting-periods', [
            'financial_year_id' => $year, 'name' => 'Duplicate', 'period_number' => 2,
            'start_date' => '2026-07-15', 'end_date' => '2026-08-15',
        ])->assertUnprocessable();
        $this->putJson('/api/accounting-preferences', ['company_financial_profile_id' => $profile, 'auto_post_inventory' => false])->assertOk();
    }
}
