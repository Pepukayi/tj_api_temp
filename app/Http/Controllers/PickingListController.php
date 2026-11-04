<?php

namespace App\Http\Controllers;

use App\Models\DimWarehouse;
use App\Models\PickingList;
use App\Models\Product;
use App\Models\PurchaseOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PickingListController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Log::debug(__METHOD__.' - listing picking lists');
        $perPage = min(100, max(1, $request->integer('per_page', 25)));
        $lists = PickingList::with(['warehouse', 'user', 'lines.product'])
            ->latest('id')
            ->paginate($perPage);
        Log::debug(__METHOD__.' - listed picking lists', ['count' => $lists->count()]);

        return response()->json($lists);
    }

    public function unpickedOrders(): JsonResponse
    {
        Log::debug(__METHOD__.' - listing orders that have not been picked');
        $pickedIds = PickingList::query()->whereNotNull('order_id')->pluck('order_id');
        $orders = PurchaseOrder::query()
            ->when($pickedIds->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $pickedIds))
            ->orderBy('id')
            ->get(['id'])
            ->map(fn (PurchaseOrder $order) => [
                'id' => $order->id,
                'order_number' => (string) $order->id,
            ])
            ->values();

        return response()->json(['data' => $orders]);
    }

    public function pickers(): JsonResponse
    {
        $pickers = collect(config('picking.pickers', []))
            ->filter(fn ($name) => is_string($name) && $name !== '')
            ->values()
            ->map(fn (string $name) => ['id' => $name, 'name' => $name]);

        return response()->json(['data' => $pickers]);
    }

    public function store(Request $request): JsonResponse
    {
        Log::debug(__METHOD__.' - creating picking list', ['fields' => array_keys($request->all())]);
        $data = $this->validated($request);

        $warehouse = DimWarehouse::findOrFail($data['warehouse_id']);
        if (! $warehouse->is_active) {
            throw ValidationException::withMessages([
                'warehouse_id' => 'Choose an active warehouse.',
            ]);
        }

        $products = Product::whereIn('id', collect($data['lines'])->pluck('product_id'))->get()->keyBy('id');
        foreach ($data['lines'] as $line) {
            $product = $products->get($line['product_id']);
            if ($product && $this->isNonStock($product)) {
                throw ValidationException::withMessages([
                    'lines' => ["{$product->product_code} is not a stock item."],
                ]);
            }
        }

        $list = DB::transaction(function () use ($data, $request, $products) {
            $list = PickingList::create([
                'warehouse_id' => $data['warehouse_id'],
                'order_id' => $data['order_id'],
                'picker' => $data['picker'],
                'pick_date' => $data['pick_date'],
                'order_number' => (string) $data['order_id'],
                'status' => 'open',
                'created_by' => $request->user()->id,
            ]);

            foreach ($data['lines'] as $line) {
                $product = $products->get($line['product_id']);
                $quantity = round((float) $line['quantity'], 4);
                if ($quantity <= 0) {
                    throw ValidationException::withMessages([
                        'lines' => ['Enter a quantity greater than zero.'],
                    ]);
                }

                $list->lines()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'location' => $line['location'] ?? null,
                ]);
            }

            return $list;
        });

        Log::debug(__METHOD__.' - created picking list', ['picking_list_id' => $list->id]);

        return response()->json($list->load(['warehouse', 'user', 'lines.product']), 201);
    }

    public function show(PickingList $pickingList): JsonResponse
    {
        Log::debug(__METHOD__.' - loading picking list', ['picking_list_id' => $pickingList->id]);

        return response()->json($pickingList->load(['warehouse', 'user', 'lines.product']));
    }

    public function confirm(PickingList $pickingList): JsonResponse
    {
        Log::debug(__METHOD__.' - confirming picking list', ['picking_list_id' => $pickingList->id]);
        if ($pickingList->status === 'picked') {
            throw ValidationException::withMessages([
                'status' => 'This picking list is already picked.',
            ]);
        }

        $pickingList->update(['status' => 'picked']);
        Log::debug(__METHOD__.' - confirmed picking list', ['picking_list_id' => $pickingList->id]);

        return response()->json($pickingList->load(['warehouse', 'user', 'lines.product']));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'warehouse_id' => ['required', 'integer', Rule::exists(DimWarehouse::class, 'id')],
            'picker' => ['required', 'string', Rule::in(config('picking.pickers', []))],
            'pick_date' => ['required', 'date'],
            'order_id' => ['required', 'integer', Rule::exists(PurchaseOrder::class, 'id'), Rule::unique(PickingList::class, 'order_id')],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'integer', 'distinct', Rule::exists(Product::class, 'id')],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.location' => ['nullable', 'string', 'max:255'],
        ], [
            'warehouse_id.exists' => 'Select a warehouse from the list.',
            'picker.in' => 'Choose a picker from the list.',
            'order_id.exists' => 'Choose an order from the list.',
            'order_id.unique' => 'That order has already been picked.',
            'lines.required' => 'Add at least one item to pick.',
            'lines.min' => 'Add at least one item to pick.',
            'lines.*.product_id.exists' => 'Each line needs a product from the catalogue.',
            'lines.*.product_id.distinct' => 'Each product can only appear once on a picking list.',
            'lines.*.quantity.gt' => 'Enter a quantity greater than zero.',
        ]);
    }

    private function isNonStock(Product $product): bool
    {
        $productType = strtolower(str_replace([' ', '-', '_'], '', (string) $product->product_type));

        return str_contains($productType, 'nonstock');
    }
}
