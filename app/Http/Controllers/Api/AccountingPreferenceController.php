<?php

namespace App\Http\Controllers\Api;

use App\Models\AccountingPreference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountingPreferenceController extends AccountingFoundationController
{
    public function show(Request $request): JsonResponse
    {
        $this->permission($request, 'accounting.foundation.view');
        $data = $request->validate(['company_financial_profile_id' => ['required', 'integer', Rule::exists('company_financial_profiles', 'id')]]);
        return response()->json(AccountingPreference::firstOrCreate(['company_financial_profile_id' => $data['company_financial_profile_id']]));
    }

    public function update(Request $request): JsonResponse
    {
        $this->permission($request, 'accounting.foundation.manage');
        $data = $request->validate([
            'company_financial_profile_id' => ['required', 'integer', Rule::exists('company_financial_profiles', 'id')],
            'allow_backdated_entries' => 'sometimes|boolean',
            'require_journal_approval' => 'sometimes|boolean',
            'auto_post_inventory' => 'sometimes|boolean',
            'date_format' => ['sometimes', Rule::in(['Y-m-d', 'd/m/Y', 'm/d/Y'])],
        ]);
        $id = $data['company_financial_profile_id'];
        unset($data['company_financial_profile_id']);
        return response()->json(AccountingPreference::updateOrCreate(['company_financial_profile_id' => $id], $data));
    }
}
