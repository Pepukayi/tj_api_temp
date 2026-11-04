<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TaxAdjustmentNote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class Stage2CreditNoteController extends Controller {
    public function approve(Request $request, int $creditNote): JsonResponse {
        abort_unless($request->user()?->can('stage2.29.manage'),403);
        abort_unless($request->user()?->hasAnyRole(['Finance','System Admin']),403);
        $input=$request->validate(['company_financial_profile_id'=>'required|integer|exists:company_financial_profiles,id']);
        $note=TaxAdjustmentNote::query()->where('type','credit')
             ->whereIn('tax_invoice_id', \App\Models\TaxInvoice::where('company_financial_profile_id',$input['company_financial_profile_id'])->select('id'))
             ->findOrFail($creditNote);
        abort_unless($note->status==='draft',409);
        $note->status='approved'; $note->save();
        return response()->json($note);
    }
    public function post(Request $request, int $creditNote): JsonResponse {
        abort_unless($request->user()?->can('stage2.29.manage'),403);
        return response()->json(['status'=>'integration_required','message'=>'Posting requires VAT, AR and GL integration; no accounting mutation performed.'],501);
    }
}
