<?php

namespace App\Http\Controllers\Api;

use App\Models\AccountingPeriod;
use App\Models\FinancialYear;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountingPeriodController extends AccountingFoundationController
{
    public function index(Request $request): JsonResponse
    {
        $this->permission($request, 'accounting.foundation.view');
        $query = AccountingPeriod::query();
        if ($request->filled('financial_year_id')) {
            $query->where('financial_year_id', $request->integer('financial_year_id'));
        }
        return response()->json($query->orderBy('financial_year_id')->orderBy('period_number')->paginate(50));
    }

    public function show(Request $request, AccountingPeriod $accountingPeriod): JsonResponse
    {
        $this->permission($request, 'accounting.foundation.view');
        return response()->json($accountingPeriod);
    }

    public function store(Request $request): JsonResponse
    {
        $this->permission($request, 'accounting.foundation.manage');
        $data = $request->validate([
            'financial_year_id' => ['required', 'integer', Rule::exists('financial_years', 'id')],
            'name' => 'required|string|max:100',
            'period_number' => 'required|integer|between:1,13',
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d',
        ]);
        return DB::transaction(function () use ($data) {
            $year = FinancialYear::whereKey($data['financial_year_id'])->lockForUpdate()->firstOrFail();
            if ($year->status === 'closed') {
                throw ValidationException::withMessages(['financial_year_id' => 'Financial year is closed.']);
            }
            if ($data['start_date'] > $data['end_date'] ||
                $data['start_date'] < $year->start_date->format('Y-m-d') ||
                $data['end_date'] > $year->end_date->format('Y-m-d')) {
                throw ValidationException::withMessages(['start_date' => 'Period dates must fall within the financial year.']);
            }
            if (AccountingPeriod::where('financial_year_id', $year->id)->where('period_number', $data['period_number'])->exists() ||
                AccountingPeriod::where('financial_year_id', $year->id)->whereDate('start_date', '<=', $data['end_date'])->whereDate('end_date', '>=', $data['start_date'])->exists()) {
                throw ValidationException::withMessages(['start_date' => 'Period number or date range overlaps an existing period.']);
            }
            return response()->json(AccountingPeriod::create($data), 201);
        });
    }

    public function open(Request $request, AccountingPeriod $accountingPeriod): JsonResponse
    {
        $this->permission($request, 'accounting.period.manage');
        return DB::transaction(function () use ($accountingPeriod, $request) {
            $period = AccountingPeriod::whereKey($accountingPeriod->id)->lockForUpdate()->firstOrFail();
            $year = FinancialYear::whereKey($period->financial_year_id)->lockForUpdate()->firstOrFail();
            if ($year->status === 'closed' || $period->status !== 'closed') {
                throw ValidationException::withMessages(['status' => 'Only a closed period in a non-closed year can be opened.']);
            }
            $period->update(['status' => 'open', 'opened_at' => now(), 'opened_by' => $request->user()->id]);
            if ($year->status === 'draft') $year->update(['status' => 'open']);
            return response()->json($period->fresh());
        });
    }

    public function close(Request $request, AccountingPeriod $accountingPeriod): JsonResponse
    {
        $this->permission($request, 'accounting.period.manage');
        return DB::transaction(function () use ($accountingPeriod, $request) {
            $period = AccountingPeriod::whereKey($accountingPeriod->id)->lockForUpdate()->firstOrFail();
            if ($period->status !== 'open') {
                throw ValidationException::withMessages(['status' => 'Only an open period can be closed.']);
            }
            $period->update(['status' => 'closed', 'closed_at' => now(), 'closed_by' => $request->user()->id]);
            return response()->json($period->fresh());
        });
    }
}
