<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Stage2ReportController extends Controller
{
    public function show(Request $request, string $report): JsonResponse
    {
        $stage = config("stage2.reports.$report");
        abort_unless($stage, 404);
        abort_unless($request->user()?->can("stage2.$stage.view"), 403);
        $input = $request->validate([
            'company_financial_profile_id' => 'required|integer|exists:company_financial_profiles,id',
            'from' => 'sometimes|date', 'to' => 'sometimes|date|after_or_equal:from',
        ]);
        abort_unless($request->user()?->hasAnyRole(['Finance','System Admin']), 403);
        $company = (int) $input['company_financial_profile_id'];
        // Reports must never fabricate totals from unposted or incomplete data.
        if (in_array($report, ['reports/balance-sheet','reports/profit-loss','reports/cash-flow'])) {
            $rows = DB::table('gl_entries as e')->join('accounts as a','a.id','=','e.account_id')
                ->where('e.company_financial_profile_id',$company)
                ->when(isset($input['from']),fn($q)=>$q->whereDate('e.entry_date','>=',$input['from']))
                ->when(isset($input['to']),fn($q)=>$q->whereDate('e.entry_date','<=',$input['to']))
                ->selectRaw('a.id as account_id, a.number, a.name, SUM(e.debit) as total_debit, SUM(e.credit) as total_credit')
                ->groupBy('a.id','a.number','a.name')->orderBy('a.number')->get();
            return response()->json(['report'=>$report,'company_financial_profile_id'=>$company,
                'status'=>'ledger_extract_only','warning'=>'Account classifications, opening balances and cash-flow mappings must be validated before using as statutory financial statements.', 'accounts'=>$rows]);
        }
        return response()->json(['report'=>$report,'status'=>'integration_required',
            'message'=>'This report requires the related transaction source and accounting mapping. No invented financial values are returned.'], 501);
    }
}
