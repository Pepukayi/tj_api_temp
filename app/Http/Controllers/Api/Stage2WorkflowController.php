<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Stage2Record;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Stage2WorkflowController extends Controller
{
    public function action(Request $request, int $id, string $resource, string $action): JsonResponse
    {
        $cfg = config("stage2.resources.$resource");
        abort_unless($cfg, 404);
        abort_unless($request->user()?->can('stage2.'.$cfg['stage'].'.manage'),403);
        abort_unless($request->user()?->hasAnyRole(['Finance','System Admin']), 403);
        $input=$request->validate(['company_financial_profile_id'=>'required|integer|exists:company_financial_profiles,id']);
        $record=(new Stage2Record)->forResource($resource)->newQuery()
            ->where('company_financial_profile_id',(int)$input['company_financial_profile_id'])->findOrFail($id);
        // These operations require business-specific controls, transactions and journal integrations.
        // Never change status to 'posted', 'issued', 'fulfilled' without those controls.
        if (in_array($action,['post','issue','send','fulfil','convert-to-order','reconcile','close','depreciate'])) {
            return response()->json(['status'=>'integration_required','message'=>'Workflow requires accounting/inventory/communication integration; no mutation performed.'],501);
        }
        abort_unless(in_array($action,['approve','confirm','reject']),404);
        abort_unless($record->status === 'draft',409,'Only draft records may be changed by this workflow.');
        $record->status = ['approve'=>'approved','confirm'=>'confirmed','reject'=>'rejected'][$action];
        $record->save();
        return response()->json($record);
    }
}
