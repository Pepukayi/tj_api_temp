<?php

namespace App\Http\Controllers;

use App\Models\DimWarehouse;
use App\Models\Document;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptLine;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class GoodsReceiptController extends Controller
{
    private const DOCUMENT_DISK = 's3-private';
    private const MOVEMENT_SEQUENCE = 'fact_inventory_movement';

    public function index(): JsonResponse
    {
        Log::debug(__METHOD__ . ' - listing goods receipts');
        $receipts = GoodsReceipt::with([
            'purchaseOrder.supplier',
            'receivedBy',
            'warehouse',
            'supplierInvoice',
            'lines.product',
            'lines.documents',
        ])->latest()->paginate(25);

        Log::debug(__METHOD__ . ' - listed goods receipts', ['count' => $receipts->count()]);
        return response()->json($receipts);
    }

    public function store(Request $request): JsonResponse
    {
        Log::debug(__METHOD__ . ' - creating goods receipt', ['user_id' => $request->user()->id, 'fields' => array_keys($request->all())]);
        $data = $this->validateReceipt($request, true);
        $purchaseOrder = PurchaseOrder::with(['supplier', 'lines.product'])->findOrFail($data['purchase_order_id']);
        if ($purchaseOrder->status !== 'approved') {
            Log::warning(__METHOD__ . ' - rejected goods receipt for unapproved purchase order', ['purchase_order_id' => $purchaseOrder->id]);
            throw ValidationException::withMessages(['purchase_order_id' => 'Goods can only be received against an approved purchase order.']);
        }
        DimWarehouse::findOrFail($data['warehouse_id']);

        $receipt = DB::transaction(function () use ($request, $data, $purchaseOrder): GoodsReceipt {
            $receipt = GoodsReceipt::create([
                'purchase_order_id' => $purchaseOrder->id,
                'received_at' => $data['received_at'],
                'received_by' => $request->user()->id,
                'warehouse_id' => $data['warehouse_id'],
                'delivery_method' => $data['delivery_method'],
                'courier_charge' => $data['courier_charge'] ?? null,
                'status' => 'draft',
            ]);
            $receipt->grv_number = 'GRV-' . str_pad((string) $receipt->id, 8, '0', STR_PAD_LEFT);
            $receipt->save();

            $this->saveLinesAndUploads($request, $receipt, $purchaseOrder, $data['lines']);

            if ($request->hasFile('supplier_invoice')) {
                $invoice = $this->storeDocument(
                    $request->file('supplier_invoice'),
                    GoodsReceipt::class,
                    $receipt->id,
                    'supplier-invoice',
                    'goods-receipts/' . $receipt->id . '/invoice'
                );
                $receipt->supplier_invoice_document_id = $invoice->id;
                $receipt->save();
            }

            return $receipt;
        });

        Log::debug(__METHOD__ . ' - created goods receipt', ['goods_receipt_id' => $receipt->id, 'purchase_order_id' => $purchaseOrder->id]);
        return response()->json($this->receiptPayload($receipt->id), 201);
    }

    public function show(GoodsReceipt $goodsReceipt): JsonResponse
    {
        Log::debug(__METHOD__ . ' - loading goods receipt', ['goods_receipt_id' => $goodsReceipt->id]);
        $payload = $this->receiptPayload($goodsReceipt->id);
        Log::debug(__METHOD__ . ' - loaded goods receipt', ['goods_receipt_id' => $goodsReceipt->id]);
        return response()->json($payload);
    }

    public function update(Request $request, GoodsReceipt $goodsReceipt): JsonResponse
    {
        if ($goodsReceipt->status !== 'draft') {
            Log::warning(__METHOD__ . ' - rejected update of non-draft goods receipt', ['goods_receipt_id' => $goodsReceipt->id, 'status' => $goodsReceipt->status]);
            return response()->json(['message' => 'Only draft goods receipts can be edited'], 409);
        }

        Log::debug(__METHOD__ . ' - updating goods receipt', ['goods_receipt_id' => $goodsReceipt->id, 'fields' => array_keys($request->all())]);
        $data = $this->validateReceipt($request, false);
        if (isset($data['purchase_order_id']) && (int) $data['purchase_order_id'] !== $goodsReceipt->purchase_order_id) {
            Log::warning(__METHOD__ . ' - rejected purchase order reassignment', ['goods_receipt_id' => $goodsReceipt->id]);
            return response()->json(['message' => 'A goods receipt cannot be moved to a different purchase order'], 422);
        }

        $purchaseOrder = PurchaseOrder::with(['supplier', 'lines.product'])
            ->findOrFail($goodsReceipt->purchase_order_id);
        $warehouseId = $data['warehouse_id'] ?? $goodsReceipt->warehouse_id;
        DimWarehouse::findOrFail($warehouseId);

        DB::transaction(function () use ($request, $data, $goodsReceipt, $purchaseOrder, $warehouseId): void {
            $deliveryMethod = $data['delivery_method'] ?? $goodsReceipt->delivery_method;
            $courierCharge = strtolower($deliveryMethod) === 'courier'
                ? ($data['courier_charge'] ?? $goodsReceipt->courier_charge ?? 0)
                : null;

            $goodsReceipt->fill([
                'received_at' => $data['received_at'] ?? $goodsReceipt->received_at,
                'warehouse_id' => $warehouseId,
                'delivery_method' => $deliveryMethod,
                'courier_charge' => $courierCharge,
            ])->save();

            if (isset($data['lines'])) {
                $this->updateLinesAndUploads($request, $goodsReceipt, $data['lines']);
            }

            if ($request->hasFile('supplier_invoice')) {
                $invoice = $this->storeDocument(
                    $request->file('supplier_invoice'),
                    GoodsReceipt::class,
                    $goodsReceipt->id,
                    'supplier-invoice',
                    'goods-receipts/' . $goodsReceipt->id . '/invoice'
                );
                $goodsReceipt->supplier_invoice_document_id = $invoice->id;
                $goodsReceipt->save();
            }
        });

        Log::debug(__METHOD__ . ' - updated goods receipt', ['goods_receipt_id' => $goodsReceipt->id]);
        return response()->json($this->receiptPayload($goodsReceipt->id));
    }

    public function destroy(GoodsReceipt $goodsReceipt): JsonResponse
    {
        if ($goodsReceipt->status !== 'draft') {
            Log::warning(__METHOD__ . ' - rejected deletion of non-draft goods receipt', ['goods_receipt_id' => $goodsReceipt->id, 'status' => $goodsReceipt->status]);
            return response()->json(['message' => 'Only draft goods receipts can be deleted'], 409);
        }

        Log::debug(__METHOD__ . ' - deleting goods receipt', ['goods_receipt_id' => $goodsReceipt->id]);
        DB::transaction(function () use ($goodsReceipt): void {
            $documents = Document::where('owner_type', GoodsReceipt::class)
                ->where('owner_id', $goodsReceipt->id)
                ->get()
                ->merge($goodsReceipt->lines->flatMap->documents);

            foreach ($documents as $document) {
                Storage::disk(self::DOCUMENT_DISK)->delete($document->filename);
                $document->delete();
            }

            $goodsReceipt->lines()->delete();
            $goodsReceipt->delete();
        });

        Log::debug(__METHOD__ . ' - deleted goods receipt', ['goods_receipt_id' => $goodsReceipt->id]);
        return response()->json(['message' => 'Goods receipt deleted']);
    }

    public function confirm(Request $request, GoodsReceipt $goodsReceipt): JsonResponse
    {
        Log::debug(__METHOD__ . ' - confirming goods receipt', ['goods_receipt_id' => $goodsReceipt->id, 'user_id' => $request->user()->id]);
        try {
            DB::transaction(function () use ($request, $goodsReceipt): void {
                $receipt = GoodsReceipt::query()
                    ->whereKey($goodsReceipt->id)
                    ->lockForUpdate()
                    ->with(['purchaseOrder', 'lines.purchaseOrderLine.product'])
                    ->firstOrFail();

                if ($receipt->status !== 'draft') {
                    throw ValidationException::withMessages(['status' => 'This goods receipt has already been confirmed.']);
                }

                foreach ($receipt->lines as $line) {
                    $poLine = $line->purchaseOrderLine;
                    $product = $line->product;
                    if (! $poLine || ! $product || $poLine->purchase_order_id !== $receipt->purchase_order_id) {
                        throw ValidationException::withMessages(['lines' => 'A GRV line no longer matches a product on its purchase order.']);
                    }
                    if ($poLine->product?->product_code !== $line->product_code) {
                        throw ValidationException::withMessages(['lines' => "Product code {$line->product_code} no longer matches the purchase order."]);
                    }

                    $previouslyClosedQuantity = (float) GoodsReceiptLine::query()
                        ->where('purchase_order_line_id', $poLine->id)
                        ->where('goods_receipt_id', '!=', $receipt->id)
                        ->whereHas('goodsReceipt', fn($query) => $query->where('status', 'confirmed'))
                        ->sum(DB::raw('quantity_received + quantity_short'));
                    $remainingQuantity = max(0, (float) $poLine->quantity - $previouslyClosedQuantity);
                    $received = (float) $line->quantity_received;
                    $short = (float) $line->quantity_short;
                    $damaged = (float) $line->quantity_damaged;

                    if ($received + $short > $remainingQuantity) {
                        throw ValidationException::withMessages([
                            'lines' => "Received and shortage quantities for {$line->product_code} exceed the outstanding PO quantity ({$remainingQuantity}).",
                        ]);
                    }
                    if ($damaged > $received) {
                        throw ValidationException::withMessages(['lines' => "Damaged quantity for {$line->product_code} cannot exceed received quantity."]);
                    }

                    if ($this->isNonStock($product)) {
                        if (! $line->general_ledger_code) {
                            throw ValidationException::withMessages(['lines' => "A general ledger code is required for non-stock item {$line->product_code}."]);
                        }
                        continue;
                    }

                    if ($this->requiresPriceReview($line, $product) && ! $line->selling_price_reviewed) {
                        throw ValidationException::withMessages([
                            'lines' => "Review the selling price for {$line->product_code} before confirming this goods receipt.",
                        ]);
                    }

                    $goodQuantity = $received - $damaged;
                    if ($goodQuantity > 0) {
                        $this->recordStockMovement($receipt, $line, $product, $goodQuantity);
                    }

                    $product->standard_cost = $line->invoice_unit_price;
                    if ($line->new_selling_price !== null) {
                        $product->list_price = $line->new_selling_price;
                    }
                    $product->save();
                }

                $receipt->status = 'confirmed';
                $receipt->confirmed_by = $request->user()->id;
                $receipt->confirmed_at = now();
                $receipt->save();
            });
        } catch (ValidationException $exception) {
            Log::warning(__METHOD__ . ' - goods receipt confirmation validation failed', ['goods_receipt_id' => $goodsReceipt->id]);
            throw $exception;
        } catch (Throwable $exception) {
            Log::error(__METHOD__ . ' - goods receipt confirmation failed', ['goods_receipt_id' => $goodsReceipt->id, 'exception' => $exception::class]);
            report($exception);
            return response()->json(['message' => 'Unable to confirm goods receipt'], 500);
        }

        Log::debug(__METHOD__ . ' - confirmed goods receipt', ['goods_receipt_id' => $goodsReceipt->id, 'user_id' => $request->user()->id]);
        return response()->json($this->receiptPayload($goodsReceipt->id));
    }

    public function purchaseOrderDocument(GoodsReceipt $goodsReceipt): StreamedResponse|JsonResponse
    {
        $document = Document::query()
            ->where('owner_type', 'PurchaseOrder')
            ->where('owner_id', $goodsReceipt->purchase_order_id)
            ->where('doc_type', 'purchase-order')
            ->latest('id')
            ->first();

        if (! $document || ! Storage::disk(self::DOCUMENT_DISK)->exists($document->filename)) {
            Log::warning(__METHOD__ . ' - purchase order document not found for goods receipt', ['goods_receipt_id' => $goodsReceipt->id, 'purchase_order_id' => $goodsReceipt->purchase_order_id]);
            return response()->json(['message' => 'Purchase order PDF was not found'], 404);
        }

        $stream = Storage::disk(self::DOCUMENT_DISK)->readStream($document->filename);
        if (! is_resource($stream)) {
            Log::error(__METHOD__ . ' - failed to open purchase order document', ['goods_receipt_id' => $goodsReceipt->id]);
            return response()->json(['message' => 'Unable to read purchase order PDF'], 404);
        }

        Log::debug(__METHOD__ . ' - streaming purchase order document', ['goods_receipt_id' => $goodsReceipt->id, 'document_id' => $document->id]);
        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . basename($document->filename) . '"',
        ]);
    }

    private function validateReceipt(Request $request, bool $creating): array
    {
        $courier = strtolower((string) $request->input('delivery_method')) === 'courier';
        $rules = [
            'purchase_order_id' => [$creating ? 'required' : 'sometimes', 'integer', 'exists:purchase_orders,id'],
            'received_at' => [$creating ? 'required' : 'sometimes', 'date'],
            'warehouse_id' => [$creating ? 'required' : 'sometimes', 'integer'],
            'delivery_method' => [$creating ? 'required' : 'sometimes', 'string', 'max:80'],
            'courier_charge' => [Rule::requiredIf($courier), 'nullable', 'numeric', 'min:0'],
            'supplier_invoice' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:20480'],
            'lines' => [$creating ? 'required' : 'sometimes', 'array', 'min:1'],
            'lines.*.id' => $creating
                ? ['prohibited']
                : ['sometimes', 'nullable', 'integer', 'exists:goods_receipt_lines,id'],
            'lines.*.product_code' => [$creating ? 'required' : 'sometimes', 'string', 'max:255'],
            'lines.*.quantity_received' => [$creating ? 'required' : 'sometimes', 'numeric', 'min:0'],
            'lines.*.quantity_short' => ['nullable', 'numeric', 'min:0'],
            'lines.*.quantity_damaged' => ['nullable', 'numeric', 'min:0'],
            'lines.*.invoice_unit_price' => [$creating ? 'required' : 'sometimes', 'numeric', 'min:0'],
            'lines.*.new_selling_price' => ['nullable', 'numeric', 'min:0'],
            'lines.*.selling_price_reviewed' => ['nullable', 'boolean'],
            'lines.*.general_ledger_code' => ['nullable', 'string', 'max:100'],
            'lines.*.good_photos' => ['nullable', 'array', 'max:8'],
            'lines.*.good_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'lines.*.damaged_photos' => ['nullable', 'array', 'max:8'],
            'lines.*.damaged_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];

        $data = $request->validate($rules);
        if ($courier && empty($data['courier_charge'])) {
            $data['courier_charge'] = 0;
        }

        return $data;
    }

    private function saveLinesAndUploads(Request $request, GoodsReceipt $receipt, PurchaseOrder $purchaseOrder, array $lines): void
    {
        $seenCodes = [];
        foreach ($lines as $index => $input) {
            $code = trim($input['product_code']);
            if (in_array($code, $seenCodes, true)) {
                Log::warning(__METHOD__ . ' - duplicate product code on goods receipt', ['goods_receipt_id' => $receipt->id]);
                throw ValidationException::withMessages(['lines' => "Product code {$code} appears more than once."]);
            }
            $seenCodes[] = $code;

            $matches = $purchaseOrder->lines->filter(
                fn(PurchaseOrderLine $poLine) => $poLine->product?->product_code === $code
            );
            if ($matches->count() !== 1) {
                Log::warning(__METHOD__ . ' - product code did not match exactly one PO line', ['goods_receipt_id' => $receipt->id, 'match_count' => $matches->count()]);
                throw ValidationException::withMessages(['lines' => "Product code {$code} must match exactly one line on the purchase order."]);
            }

            /** @var PurchaseOrderLine $poLine */
            $poLine = $matches->first();
            $product = $poLine->product;
            if (! $product) {
                Log::warning(__METHOD__ . ' - product missing for PO line', ['goods_receipt_id' => $receipt->id, 'purchase_order_line_id' => $poLine->id]);
                throw ValidationException::withMessages(['lines' => "Product code {$code} does not resolve to a product."]);
            }
            $isNonStock = $this->isNonStock($product);
            if ($isNonStock && empty($input['general_ledger_code'])) {
                Log::warning(__METHOD__ . ' - non-stock GRV line missing general ledger code', ['goods_receipt_id' => $receipt->id, 'purchase_order_line_id' => $poLine->id]);
                throw ValidationException::withMessages(['lines' => "A general ledger code is required for non-stock item {$code}."]);
            }

            $line = $receipt->lines()->create([
                'purchase_order_line_id' => $poLine->id,
                'product_id' => $product->id,
                'product_code' => $code,
                'description' => $product->product_name,
                'quantity_ordered' => $poLine->quantity,
                'quantity_received' => $input['quantity_received'],
                'quantity_short' => $input['quantity_short'] ?? 0,
                'quantity_damaged' => $input['quantity_damaged'] ?? 0,
                'invoice_unit_price' => $input['invoice_unit_price'],
                'new_selling_price' => $input['new_selling_price'] ?? null,
                'selling_price_reviewed' => $input['selling_price_reviewed'] ?? false,
                'general_ledger_code' => $input['general_ledger_code'] ?? null,
            ]);

            foreach (['good_photos' => 'goods-good', 'damaged_photos' => 'goods-damaged'] as $field => $docType) {
                foreach ($request->file("lines.{$index}.{$field}", []) as $photo) {
                    $this->storeDocument(
                        $photo,
                        GoodsReceiptLine::class,
                        $line->id,
                        $docType,
                        'goods-receipts/' . $receipt->id . '/' . $docType
                    );
                }
            }
        }
    }

    private function updateLinesAndUploads(Request $request, GoodsReceipt $receipt, array $lines): void
    {
        $updatableFields = [
            'quantity_received',
            'quantity_short',
            'quantity_damaged',
            'invoice_unit_price',
            'new_selling_price',
            'selling_price_reviewed',
            'general_ledger_code',
        ];

        foreach ($lines as $index => $input) {
            $line = isset($input['id'])
                ? $receipt->lines()->with('product')->find($input['id'])
                : $receipt->lines()->with('product')->orderBy('id')->get()->get((int) $index);
            if (! $line) {
                Log::warning(__METHOD__ . ' - GRV line does not belong to receipt', [
                    'goods_receipt_id' => $receipt->id,
                    'goods_receipt_line_id' => $input['id'] ?? null,
                    'line_index' => $index,
                ]);
                throw ValidationException::withMessages([
                    "lines.{$index}.id" => 'The selected line does not exist on this goods receipt.',
                ]);
            }

            if (isset($input['product_code']) && $input['product_code'] !== $line->product_code) {
                throw ValidationException::withMessages([
                    "lines.{$index}.product_code" => 'A GRV line cannot be changed to a different product.',
                ]);
            }

            $lineUpdates = array_intersect_key($input, array_flip($updatableFields));
            if ($lineUpdates !== []) {
                $line->fill($lineUpdates)->save();
                Log::debug(__METHOD__ . ' - updated goods receipt line', [
                    'goods_receipt_id' => $receipt->id,
                    'goods_receipt_line_id' => $line->id,
                    'fields' => array_keys($lineUpdates),
                ]);
            }

            foreach (['good_photos' => 'goods-good', 'damaged_photos' => 'goods-damaged'] as $field => $docType) {
                foreach ($request->file("lines.{$index}.{$field}", []) as $photo) {
                    $this->storeDocument(
                        $photo,
                        GoodsReceiptLine::class,
                        $line->id,
                        $docType,
                        'goods-receipts/' . $receipt->id . '/' . $docType
                    );
                }
            }
        }
    }

    private function storeDocument(UploadedFile $file, string $ownerType, int $ownerId, string $docType, string $directory): Document
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $filename = $directory . '/' . Str::uuid() . '.' . $extension;
        $storedPath = Storage::disk(self::DOCUMENT_DISK)->putFileAs(
            $directory,
            $file,
            basename($filename)
        );

        if (! $storedPath) {
            Log::error(__METHOD__ . ' - failed to store goods receipt document', ['owner_type' => $ownerType, 'owner_id' => $ownerId, 'doc_type' => $docType]);
            throw new \RuntimeException('Unable to store uploaded goods receipt document.');
        }

        $document = Document::create([
            'owner_type' => $ownerType,
            'owner_id' => $ownerId,
            'name' => $file->getClientOriginalName(),
            'filename' => $storedPath,
            'size' => $file->getSize(),
            'doc_type' => $docType,
            'file_ext' => $extension,
        ]);

        Log::debug(__METHOD__ . ' - stored goods receipt document', ['document_id' => $document->id, 'owner_type' => $ownerType, 'owner_id' => $ownerId, 'doc_type' => $docType]);

        return $document;
    }

    private function receiptPayload(int $receiptId): array
    {
        $receipt = GoodsReceipt::with([
            'purchaseOrder.supplier',
            'receivedBy',
            'warehouse',
            'supplierInvoice',
            'confirmedBy',
            'lines.product',
            'lines.documents',
        ])->findOrFail($receiptId);

        $purchaseOrderDocument = Document::query()
            ->where('owner_type', 'PurchaseOrder')
            ->where('owner_id', $receipt->purchase_order_id)
            ->where('doc_type', 'purchase-order')
            ->latest('id')
            ->first();

        $lines = $receipt->lines->map(function (GoodsReceiptLine $line): array {
            $product = $line->product;
            $nonStock = $product ? $this->isNonStock($product) : false;
            $priceReviewRequired = $product && $this->requiresPriceReview($line, $product);

            return [
                ...$line->toArray(),
                'price_review' => [
                    'required' => $priceReviewRequired,
                    'reviewed' => (bool) $line->selling_price_reviewed,
                    'current_selling_price' => $product?->list_price,
                    'current_standard_cost' => $product?->standard_cost,
                    'invoice_unit_cost' => $line->invoice_unit_price,
                    'proposed_selling_price' => $line->new_selling_price,
                ],
            ];
        });

        return [
            ...$receipt->toArray(),
            'lines' => $lines,
            'purchase_order_document' => $purchaseOrderDocument,
            'purchase_order_document_url' => $purchaseOrderDocument
                ? route('goods-receipts.purchase-order-document', $receipt->id)
                : null,
        ];
    }

    private function isNonStock(Product $product): bool
    {
        $productType = strtolower(str_replace([' ', '-', '_'], '', (string) $product->product_type));

        return str_contains($productType, 'nonstock');
    }

    private function requiresPriceReview(GoodsReceiptLine $line, Product $product): bool
    {
        if ($this->isNonStock($product)) {
            return false;
        }

        $invoiceCostChanged = round((float) $line->invoice_unit_price, 4)
            !== round((float) $product->standard_cost, 4);
        $sellingPriceChanged = $line->new_selling_price !== null
            && round((float) $line->new_selling_price, 2) !== round((float) $product->list_price, 2);

        return $invoiceCostChanged || $sellingPriceChanged;
    }

    private function recordStockMovement(GoodsReceipt $receipt, GoodsReceiptLine $line, Product $product, float $quantity): void
    {
        $driver = DB::connection()->getDriverName();
        $table = $driver === 'sqlite' ? 'fact_inventory_movement' : 'tj_api.fact_inventory_movement';

        DB::table('inventory_movement_sequences')->insertOrIgnore([
            'name' => self::MOVEMENT_SEQUENCE,
            'last_value' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = DB::table('inventory_movement_sequences')
            ->where('name', self::MOVEMENT_SEQUENCE)
            ->lockForUpdate()
            ->first();
        $latestCode = (int) (DB::table($table)->max('movement_code') ?? 0);
        $movementCode = max((int) $sequence->last_value, $latestCode) + 1;

        DB::table('inventory_movement_sequences')
            ->where('id', $sequence->id)
            ->update(['last_value' => $movementCode, 'updated_at' => now()]);

        $now = now();
        DB::table($table)->insert([
            'movement_code' => $movementCode,
            'product_id' => $product->id,
            'supplier_id' => $receipt->purchaseOrder->supplier_id,
            'warehouse_id' => $receipt->warehouse_id,
            'movement_date' => $receipt->received_at,
            'movement_type' => 'PURCHASE_RECEIPT',
            'quantity_in' => $quantity,
            'quantity_out' => 0,
            'unit_cost' => $line->invoice_unit_price,
            'reference_type' => GoodsReceipt::class,
            'reference_id' => $receipt->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        Log::debug(__METHOD__ . ' - recorded inventory movement', [
            'goods_receipt_id' => $receipt->id,
            'movement_code' => $movementCode,
            'product_id' => $product->id,
            'quantity_in' => $quantity,
        ]);
    }
}
