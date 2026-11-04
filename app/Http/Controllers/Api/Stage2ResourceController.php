<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Stage2Record;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Company-scoped API for Stage 2 supporting records.
 * IMPORTANT: financial posting/approval is NOT implemented by generic record transitions.
 */
class Stage2ResourceController extends Controller
{
    private function authorizeStage(Request $request, string $resource, bool $write): array
    {
        $cfg = config("stage2.resources.$resource");
        abort_unless(is_array($cfg), 404);
        $permission = 'stage2.' . $cfg['stage'] . '.' . ($write ? 'manage' : 'view');
        abort_unless($request->user()?->can($permission), 403, 'Missing permission: ' . $permission);
        return $cfg;
    }

    private function company(Request $request): int
    {
        // Explicitly do not infer an arbitrary first company, and never accept a missing company.
        $data = $request->validate(['company_financial_profile_id' => 'required|integer|exists:company_financial_profiles,id']);
        $id = (int) $data['company_financial_profile_id'];
        // A business-scoped authorization rule is mandatory in a multi-company deployment.
        // Until an assignment model exists, deny non-admin users when multiple companies exist.
        if (! $request->user()?->hasRole('System Admin') && ! $request->user()?->hasRole('Finance')) {
            abort(403, 'Company scope requires a finance or system admin role.');
        }
        return $id;
    }

    private function query(string $resource, int $company)
    {
        return (new Stage2Record)->forResource($resource)->newQuery()->where('company_financial_profile_id', $company);
    }

    public function index(Request $request, string $resource): JsonResponse
    {
        $this->authorizeStage($request, $resource, false);
        $company = $this->company($request);
        return response()->json($this->query($resource, $company)->orderByDesc('id')->paginate(min(100, max(1, (int) $request->query('per_page', 25)))));
    }

    public function show(Request $request, int $id, string $resource): JsonResponse
    {
        $this->authorizeStage($request, $resource, false);
        return response()->json($this->query($resource, $this->company($request))->findOrFail($id));
    }

    private function payload(Request $request, array $cfg, bool $creation): array
    {
        $rules = ['code' => 'sometimes|nullable|string|max:100', 'name' => 'sometimes|nullable|string|max:255',
            'description' => 'sometimes|nullable|string', 'amount' => 'sometimes|nullable|numeric|gte:0',
            'currency_code' => 'sometimes|nullable|string|size:3',
            'metadata' => 'sometimes|nullable|array'];
        foreach ($cfg['fields'] as $field) {
            if (str_ends_with($field,'_id')) $rules[$field] = 'sometimes|nullable|integer|min:1';
            elseif (in_array($field, ['document_date','due_date','event_date','effective_from','effective_to','acquisition_date'])) $rules[$field] = 'sometimes|nullable|date';
            elseif (in_array($field,['rate'])) $rules[$field] = 'sometimes|nullable|numeric|between:0,100';
            elseif (in_array($field,['useful_life_months'])) $rules[$field] = 'sometimes|nullable|integer|min:1';
            else $rules[$field] = 'sometimes|nullable|string|max:255';
        }
        return Validator::make($request->all(), $rules)->validate();
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $cfg = $this->authorizeStage($request, $resource, true);
        $company = $this->company($request);
        $data = $this->payload($request, $cfg, true);
        $data['company_financial_profile_id'] = $company;
        $data['created_by'] = $request->user()->getAuthIdentifier();
        $data['status'] = 'draft';
        return response()->json((new Stage2Record)->forResource($resource)->newQuery()->create($data), 201);
    }

    public function update(Request $request, int $id, string $resource): JsonResponse
    {
        $cfg = $this->authorizeStage($request, $resource, true);
        $record = $this->query($resource, $this->company($request))->findOrFail($id);
        abort_unless($record->status === 'draft', 409, 'Only draft records can be edited.');
        $record->update($this->payload($request, $cfg, false));
        return response()->json($record->refresh());
    }

    public function destroy(Request $request, int $id, string $resource): JsonResponse
    {
        $this->authorizeStage($request, $resource, true);
        $record = $this->query($resource, $this->company($request))->findOrFail($id);
        abort_unless($record->status === 'draft', 409, 'Only draft records can be deleted.');
        $record->delete();
        return response()->json(null, 204);
    }
}
