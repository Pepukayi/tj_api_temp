<?php

namespace App\Http\Controllers\Api;

use App\Models\AccountingCurrency;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountingCurrencyController extends AccountingFoundationController
{
    public function index(Request $request): JsonResponse
    {
        $this->permission($request, 'accounting.foundation.view');
        return response()->json(AccountingCurrency::orderBy('code')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $this->permission($request, 'accounting.foundation.manage');
        $data = $request->validate([
            'code' => ['required', 'string', 'size:3', Rule::unique('accounting_currencies', 'code')],
            'name' => 'required|string|max:100',
            'symbol' => 'nullable|string|max:10',
            'decimal_places' => 'sometimes|integer|between:0,6',
            'is_active' => 'sometimes|boolean',
        ]);
        $data['code'] = strtoupper($data['code']);
        return response()->json(AccountingCurrency::create($data), 201);
    }
}
