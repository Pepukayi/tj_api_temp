<?php
namespace Tests\Feature;
use App\Models\{AccountingCurrency,CompanyFinancialProfile,FinancialYear,AccountingPeriod,AccountType,Account,AccountingJournal,GlEntry,TaxInvoice};
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;
class AccountingStage2IntegrationTest extends TestCase {
    use RefreshDatabase;
    private function setupActor():void {
        $permissions=['accounting.foundation.view','accounting.foundation.manage','accounting.period.manage','accounting.coa.view','accounting.coa.manage','accounting.gl.view','accounting.gl.manage','accounting.gl.approve','accounting.gl.post','accounting.inventory.view','accounting.inventory.manage','accounting.inventory.post','accounting.tax.view','accounting.tax.manage','accounting.tax.issue'];
        foreach($permissions as $permission) Permission::findOrCreate($permission,'web');
        $user=User::factory()->create();$user->givePermissionTo($permissions);$this->actingAs($user);
    }
    private function fixture():array {
        AccountingCurrency::create(['code'=>'ZAR','name'=>'Rand']);
        $co=CompanyFinancialProfile::create(['company_code'=>'TST','company_name'=>'Test','base_currency_code'=>'ZAR']);
        $fy=FinancialYear::create(['company_financial_profile_id'=>$co->id,'code'=>'FY27','start_date'=>'2026-01-01','end_date'=>'2026-12-31','status'=>'open']);
        $period=AccountingPeriod::create(['financial_year_id'=>$fy->id,'name'=>'November','period_number'=>11,'start_date'=>'2026-11-01','end_date'=>'2026-11-30','status'=>'open']);
        $type=AccountType::create(['code'=>'ASSET','name'=>'Asset','normal_balance'=>'debit']);
        $a=Account::create(['company_financial_profile_id'=>$co->id,'account_type_id'=>$type->id,'number'=>'1000','name'=>'Cash']);
        $b=Account::create(['company_financial_profile_id'=>$co->id,'account_type_id'=>$type->id,'number'=>'1010','name'=>'Clearing']);
        return [$co,$period,$a,$b];
    }
    public function test_unbalanced_journal_is_rejected_and_balanced_draft_can_post_after_approval():void {
        $this->setupActor();[$co,$period,$a,$b]=$this->fixture();
        $payload=['company_financial_profile_id'=>$co->id,'accounting_period_id'=>$period->id,'journal_date'=>'2026-11-05','reference'=>'J-001','lines'=>[['account_id'=>$a->id,'debit'=>'100.00','credit'=>'0.00'],['account_id'=>$b->id,'debit'=>'0.00','credit'=>'90.00']]];
        $this->postJson('/api/journals',$payload)->assertUnprocessable();
        $payload['lines'][1]['credit']='100.00';
        $id=$this->postJson('/api/journals',$payload)->assertCreated()->json('id');
        $this->postJson("/api/journals/$id/post")->assertUnprocessable();
        $this->postJson("/api/journals/$id/submit")->assertOk();
        // Approval by the original creator is explicitly blocked.
        $this->postJson("/api/journals/$id/approve")->assertUnprocessable();
        $approver=User::factory()->create();$approver->givePermissionTo('accounting.gl.approve');$this->actingAs($approver);
        $this->postJson("/api/journals/$id/approve")->assertOk();
        $poster=User::factory()->create();$poster->givePermissionTo('accounting.gl.post');$this->actingAs($poster);
        $this->postJson("/api/journals/$id/post")->assertOk()->assertJsonPath('status','posted');
        $this->assertSame(2,GlEntry::where('accounting_journal_id',$id)->count());
        $this->postJson("/api/journals/$id/post")->assertUnprocessable();
    }
    public function test_invoice_issue_is_sequential_and_cannot_issue_twice():void {
        $this->setupActor();[$co]=$this->fixture();
        $id=$this->postJson('/api/tax-invoices',['company_financial_profile_id'=>$co->id,'invoice_date'=>'2026-11-05','customer_name'=>'Sample customer','lines'=>[['description'=>'Parts','quantity'=>'2','unit_price'=>'100.00','vat_amount'=>'30.00']]])->assertCreated()->json('id');
        $this->postJson("/api/tax-invoices/$id/validate")->assertOk();
        $this->postJson("/api/tax-invoices/$id/issue")->assertOk()->assertJsonPath('invoice_number','INV-000001');
        $this->postJson("/api/tax-invoices/$id/issue")->assertUnprocessable();
        $this->assertSame(1,TaxInvoice::where('status','issued')->count());
    }
    public function test_coa_is_authenticated_and_enforces_permissions():void {
        $this->getJson('/api/accounts')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson('/api/accounts')->assertForbidden();
    }
}
