<?php

namespace App\Http\Controllers\Api;

use App\Models\CompanyFinancialProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompanyFinancialProfileController extends AccountingFoundationController
{
    public function index(Request $request): JsonResponse
    {
        $this->permission($request, 'accounting.foundation.view');
        return response()->json(CompanyFinancialProfile::orderBy('id')->paginate(25));
    }

    public function show(Request $request, CompanyFinancialProfile $companyFinancialProfile): JsonResponse
    {
        $this->permission($request, 'accounting.foundation.view');
        return response()->json($companyFinancialProfile);
    }

    public function store(Request $request): JsonResponse
    {
        $this->permission($request, 'accounting.foundation.manage');
        $data = $request->validate($this->rules());
        $data['base_currency_code'] = strtoupper($data['base_currency_code']);
        return response()->json(CompanyFinancialProfile::create($data), 201);
    }

    public function update(Request $request, CompanyFinancialProfile $companyFinancialProfile): JsonResponse
    {
        $this->permission($request, 'accounting.foundation.manage');
        $data = $request->validate($this->rules($companyFinancialProfile->id, false));
        if (isset($data['base_currency_code'])) {
            $data['base_currency_code'] = strtoupper($data['base_currency_code']);
        }
        $companyFinancialProfile->update($data);
        return response()->json($companyFinancialProfile->fresh());
    }

    private function rules(?int $ignoreId = null, bool $creating = true): array
    {
        $required = $creating ? 'required' : 'sometimes|required';
        return [
            'company_code' => [$required, 'string', 'max:30', Rule::unique('company_financial_profiles', 'company_code')->ignore($ignoreId)],
            'company_name' => [$required, 'string', 'max:200'],
            'registration_number' => 'sometimes|nullable|string|max:100',
            'tax_number' => 'sometimes|nullable|string|max:100',
            'base_currency_code' => [$required, 'string', 'size:3', Rule::exists('accounting_currencies', 'code')->where('is_active', true)],
            'financial_year_start_month' => 'sometimes|integer|between:1,12',
            'is_active' => 'sometimes|boolean',
        ];
    }
}
