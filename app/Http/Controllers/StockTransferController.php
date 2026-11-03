<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientWarehouseStock;
use App\Models\DimWarehouse;
use App\Models\FactInventoryMovement;
use App\Models\Product;
use App\Models\StockTransfer;
use App\Services\StockLedger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockTransferController extends Controller
{
    public function __construct(private StockLedger $ledger) {}

    public function index(Request $request): JsonResponse
    {
        Log::debug(__METHOD__.' - listing stock transfers');
        $perPage = min(100, max(1, $request->integer('per_page', 25)));
        $transfers = StockTransfer::with(['fromWarehouse', 'toWarehouse', 'user', 'lines.product'])
            ->latest('id')
            ->paginate($perPage);
        Log::debug(__METHOD__.' - listed stock transfers', ['count' => $transfers->count()]);

        return response()->json($transfers);
    }

    public function onHand(DimWarehouse $warehouse): JsonResponse
    {
        Log::debug(__METHOD__.' - listing warehouse stock', ['warehouse_id' => $warehouse->id]);
        $rows = FactInventoryMovement::query()
            ->where('warehouse_id', $warehouse->id)
            ->select('product_id')
            ->selectRaw('COALESCE(SUM(COALESCE(quantity_in, 0) - COALESCE(quantity_out, 0)), 0) as on_hand')
            ->groupBy('product_id')
            ->get()
            ->map(fn ($row) => [
                'product_id' => (int) $row->product_id,
                'on_hand' => round((float) $row->on_hand, 4),
            ])
            ->filter(fn (array $row) => abs($row['on_hand']) >= 0.0001)
            ->values();

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request): JsonResponse
    {
        Log::debug(__METHOD__.' - creating stock transfer', ['fields' => array_keys($request->all())]);
        $data = $request->validate([
            'from_warehouse_id' => ['required', 'integer', 'different:to_warehouse_id', Rule::exists(DimWarehouse::class, 'id')],
            'to_warehouse_id' => ['required', 'integer', 'different:from_warehouse_id', Rule::exists(DimWarehouse::class, 'id')],
            'document_date' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'integer', 'distinct', Rule::exists(Product::class, 'id')],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
        ], [
            'from_warehouse_id.exists' => 'Select a source warehouse from the list.',
            'to_warehouse_id.exists' => 'Select a destination warehouse from the list.',
            'from_warehouse_id.different' => 'Choose two different warehouses.',
            'to_warehouse_id.different' => 'Choose two different warehouses.',
            'lines.required' => 'Add at least one item to transfer.',
            'lines.min' => 'Add at least one item to transfer.',
            'lines.*.product_id.exists' => 'Each line needs a product from the catalogue.',
            'lines.*.product_id.distinct' => 'Each product can only appear once on a transfer.',
            'lines.*.quantity.gt' => 'Enter a quantity greater than zero.',
        ]);

        $from = DimWarehouse::findOrFail($data['from_warehouse_id']);
        $to = DimWarehouse::findOrFail($data['to_warehouse_id']);
        if (! $from->is_active || ! $to->is_active) {
            throw ValidationException::withMessages([
                'from_warehouse_id' => 'Choose an active warehouse.',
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

        $transfer = DB::transaction(function () use ($data, $request, $products) {
            $transfer = StockTransfer::create([
                'from_warehouse_id' => $data['from_warehouse_id'],
                'to_warehouse_id' => $data['to_warehouse_id'],
                'transfer_date' => $data['document_date'],
                'reference' => $data['reference'] ?? null,
                'status' => 'completed',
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

                $transfer->lines()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                ]);

                try {
                    $this->ledger->transferBetweenWarehouses(
                        $product,
                        (int) $data['from_warehouse_id'],
                        (int) $data['to_warehouse_id'],
                        $quantity,
                        (string) $transfer->id,
                        $data['document_date'],
                    );
                } catch (InsufficientWarehouseStock $exception) {
                    throw ValidationException::withMessages([
                        'lines' => [$exception->getMessage()],
                    ]);
                }
            }

            return $transfer;
        });

        Log::debug(__METHOD__.' - created stock transfer', ['stock_transfer_id' => $transfer->id]);

        return response()->json($transfer->load(['fromWarehouse', 'toWarehouse', 'user', 'lines.product']), 201);
    }

    public function show(StockTransfer $stockTransfer): JsonResponse
    {
        Log::debug(__METHOD__.' - loading stock transfer', ['stock_transfer_id' => $stockTransfer->id]);

        return response()->json($stockTransfer->load(['fromWarehouse', 'toWarehouse', 'user', 'lines.product']));
    }

    private function isNonStock(Product $product): bool
    {
        $productType = strtolower(str_replace([' ', '-', '_'], '', (string) $product->product_type));

        return str_contains($productType, 'nonstock');
    }
}
