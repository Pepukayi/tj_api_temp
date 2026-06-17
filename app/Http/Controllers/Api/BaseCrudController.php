<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

abstract class BaseCrudController extends Controller
{
    protected string $model;
    protected array $with = [];
    protected int $perPage = 25;

    public function index(): JsonResponse
    {
        Log::debug(__METHOD__ . ' - listing records');

        $records = $this->model::with($this->with)->paginate($this->perPage);

        return response()->json($records);
    }

    public function store(Request $request): JsonResponse
    {
        Log::debug(__METHOD__ . ' - creating record', $request->all());

        $record = $this->model::create($request->all());

        return response()->json($record, 201);
    }

    public function show(int $id): JsonResponse
    {
        Log::debug(__METHOD__ . ' - loading record', ['id' => $id]);

        $record = $this->model::with($this->with)->findOrFail($id);

        return response()->json($record);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        Log::debug(__METHOD__ . ' - updating record', ['id' => $id, 'data' => $request->all()]);

        $record = $this->model::findOrFail($id);
        $record->update($request->all());

        return response()->json($record);
    }

    public function destroy(int $id): JsonResponse
    {
        Log::debug(__METHOD__ . ' - deleting record', ['id' => $id]);

        $record = $this->model::findOrFail($id);
        $record->delete();

        return response()->json(['message' => 'Deleted successfully']);
    }
}