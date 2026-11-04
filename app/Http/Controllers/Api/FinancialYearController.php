<?php

namespace App\Http\Controllers\Api;

use App\Models\FinancialYear;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FinancialYearController extends AccountingFoundationController
{
    public function index(Request $request): JsonResponse
    {
        $this->permission($request, 'accounting.foundation.view');
        $query = FinancialYear::query();
        if ($request->filled('company_financial_profile_id')) {
            $query->where('company_financial_profile_id', $request->integer('company_financial_profile_id'));
        }
        return response()->json($query->orderByDesc('start_date')->paginate(25));
    }

    public function show(Request $request, FinancialYear $financialYear): JsonResponse
    {
        $this->permission($request, 'accounting.foundation.view');
        return response()->json($financialYear);
    }

    public function store(Request $request): JsonResponse
    {
        $this->permission($request, 'accounting.foundation.manage');
        $data = $request->validate($this->rules());
        return DB::transaction(function () use ($data) {
            $this->validateDates($data, null);
            return response()->json(FinancialYear::create($data), 201);
        });
    }

    public function update(Request $request, FinancialYear $financialYear): JsonResponse
    {
        $this->permission($request, 'accounting.foundation.manage');
        $data = $request->validate($this->rules($financialYear));
        return DB::transaction(function () use ($financialYear, $data) {
            $financialYear = FinancialYear::whereKey($financialYear->id)->lockForUpdate()->firstOrFail();
            if ($financialYear->status !== 'draft') {
                throw ValidationException::withMessages(['status' => 'Only draft financial years can be edited.']);
            }
            $merged = array_merge($financialYear->only(['company_financial_profile_id', 'start_date', 'end_date']), $data);
            $this->validateDates($merged, $financialYear->id);
            if (\App\Models\AccountingPeriod::where('financial_year_id', $financialYear->id)->exists() && array_intersect(array_keys($data), ['start_date', 'end_date', 'company_financial_profile_id'])) {
                throw ValidationException::withMessages(['start_date' => 'Cannot change year dates/company after periods exist.']);
            }
            $financialYear->update($data);
            return response()->json($financialYear->fresh());
        });
    }

    private function rules(?FinancialYear $year = null): array
    {
        $required = $year ? 'sometimes|required' : 'required';
        return [
            'company_financial_profile_id' => [$required, 'integer', Rule::exists('company_financial_profiles', 'id')],
            'code' => [$required, 'string', 'max:30', Rule::unique('financial_years', 'code')->where('company_financial_profile_id', request('company_financial_profile_id', $year?->company_financial_profile_id))->ignore($year?->id)],
            'start_date' => [$required, 'date_format:Y-m-d'],
            'end_date' => [$required, 'date_format:Y-m-d'],
        ];
    }

    private function validateDates(array $data, ?int $excludeId): void
    {
        if (CarbonImmutable::parse($data['end_date'])->lt(CarbonImmutable::parse($data['start_date']))) {
            throw ValidationException::withMessages(['end_date' => 'End date must be on or after the start date.']);
        }
        $overlap = FinancialYear::where('company_financial_profile_id', $data['company_financial_profile_id'])
            ->when($excludeId, fn ($q) => $q->whereKeyNot($excludeId))
            ->whereDate('start_date', '<=', $data['end_date'])
            ->whereDate('end_date', '>=', $data['start_date'])->exists();
        if ($overlap) {
            throw ValidationException::withMessages(['start_date' => 'Financial year overlaps another year for this company.']);
        }
    }
}
