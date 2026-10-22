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
        Log::debug(__METHOD__ . ' - listing records', [
            'model' => $this->model,
            'per_page' => $this->perPage,
        ]);

        try {
            $records = $this->model::with($this->with)->paginate($this->perPage);
        } catch (\Throwable $exception) {
            Log::error(__METHOD__ . ' - failed to list records', [
                'model' => $this->model,
                'exception' => $exception::class,
            ]);

            throw $exception;
        }

        Log::debug(__METHOD__ . ' - listed records', [
            'model' => $this->model,
            'count' => $records->count(),
        ]);

        return response()->json($records);
    }

    public function store(Request $request): JsonResponse
    {
        Log::debug(__METHOD__ . ' - creating record', [
            'model' => $this->model,
            'fields' => array_keys($request->all()),
        ]);

        try {
            $record = $this->model::create($request->all());
        } catch (\Throwable $exception) {
            Log::error(__METHOD__ . ' - failed to create record', [
                'model' => $this->model,
                'exception' => $exception::class,
            ]);

            throw $exception;
        }

        Log::debug(__METHOD__ . ' - created record', [
            'model' => $this->model,
            'id' => $record->getKey(),
        ]);

        return response()->json($record, 201);
    }

    public function show(int $id): JsonResponse
    {
        Log::debug(__METHOD__ . ' - loading record', [
            'model' => $this->model,
            'id' => $id,
        ]);

        try {
            $record = $this->model::with($this->with)->findOrFail($id);
        } catch (\Throwable $exception) {
            Log::error(__METHOD__ . ' - failed to load record', [
                'model' => $this->model,
                'id' => $id,
                'exception' => $exception::class,
            ]);

            throw $exception;
        }

        Log::debug(__METHOD__ . ' - loaded record', [
            'model' => $this->model,
            'id' => $record->getKey(),
        ]);

        return response()->json($record);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        Log::debug(__METHOD__ . ' - updating record', [
            'model' => $this->model,
            'id' => $id,
            'fields' => array_keys($request->all()),
        ]);

        try {
            $record = $this->model::findOrFail($id);
            $record->update($request->all());
        } catch (\Throwable $exception) {
            Log::error(__METHOD__ . ' - failed to update record', [
                'model' => $this->model,
                'id' => $id,
                'exception' => $exception::class,
            ]);

            throw $exception;
        }

        Log::debug(__METHOD__ . ' - updated record', [
            'model' => $this->model,
            'id' => $record->getKey(),
        ]);

        return response()->json($record);
    }

    public function destroy(int $id): JsonResponse
    {
        Log::debug(__METHOD__ . ' - deleting record', [
            'model' => $this->model,
            'id' => $id,
        ]);

        try {
            $record = $this->model::findOrFail($id);
            $record->delete();
        } catch (\Throwable $exception) {
            Log::error(__METHOD__ . ' - failed to delete record', [
                'model' => $this->model,
                'id' => $id,
                'exception' => $exception::class,
            ]);

            throw $exception;
        }

        Log::debug(__METHOD__ . ' - deleted record', [
            'model' => $this->model,
            'id' => $id,
        ]);

        return response()->json(['message' => 'Deleted successfully']);
    }
}
