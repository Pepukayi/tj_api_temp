<?php
namespace Tests\Feature;
use Tests\TestCase;

class Stage2ExtendedAccessTest extends TestCase {
    public function test_all_registered_stage2_modules_reject_unauthenticated_access(): void {
        foreach (array_keys(config('stage2.resources')) as $resource) {
            $this->getJson('/api/'.$resource.'?company_financial_profile_id=1')->assertUnauthorized();
        }
        foreach (array_keys(config('stage2.reports')) as $report) {
            $this->getJson('/api/'.$report.'?company_financial_profile_id=1')->assertUnauthorized();
        }
    }
    public function test_extended_config_covers_stages_2_6_to_2_30(): void {
        $stages = array_unique(array_merge(
            array_column(config('stage2.resources'), 'stage'), array_values(config('stage2.reports'))));
        // Stage 2.29 exposes existing credit-note routes instead of duplicating a resource.
        foreach (array_diff(range(6,30),[29]) as $stage) {
            $this->assertContains($stage, $stages);
        }
    }
}
