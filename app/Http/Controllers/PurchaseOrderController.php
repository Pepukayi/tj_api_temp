<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Product;
use App\Models\DimSupplier;
use App\Models\DimWarehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Mail;
use App\Mail\PurchaseOrderApproved;
use App\Enums\RoleName;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\File;
use App\Models\Document;

class PurchaseOrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Log::debug(__METHOD__ . ' - listing purchase orders');
        $perPage = min(100, max(1, $request->integer('per_page', 25)));
        $orders = PurchaseOrder::with(['supplier', 'warehouse', 'user', 'lines.product'])
            ->latest('id')
            ->paginate($perPage);
        Log::debug(__METHOD__ . ' - listed purchase orders', ['count' => $orders->count()]);
        return response()->json($orders);
    }

    public function store(Request $request): JsonResponse
    {
        Log::debug(__METHOD__ . ' - creating purchase order', ['fields' => array_keys($request->all())]);
        $data = $request->validate($this->rules(), $this->validationMessages());

        $order = PurchaseOrder::create([
            'supplier_id' => $data['supplier_id'],
            'delivery_to' => $data['delivery_to'] ?? null,
            'captured_by' => $request->user()->id,
            'comments' => $data['comments'] ?? null,
        ]);

        $this->replaceLines($order, $data['lines']);
        $this->calculateTotals($order);
        $order->refresh();

        Log::debug(__METHOD__ . ' - created purchase order', ['purchase_order_id' => $order->id, 'line_count' => count($data['lines'])]);
        return response()->json($order->load(['supplier', 'warehouse', 'user', 'lines.product']), 201);
    }

    public function show(PurchaseOrder $purchaseOrder): JsonResponse
    {
        Log::debug(__METHOD__ . ' - loading purchase order', ['purchase_order_id' => $purchaseOrder->id]);
        $purchaseOrder->load(['supplier', 'warehouse', 'user', 'lines.product']);
        Log::debug(__METHOD__ . ' - loaded purchase order', ['purchase_order_id' => $purchaseOrder->id]);
        return response()->json($purchaseOrder);
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder): JsonResponse
    {
        Log::debug(__METHOD__ . ' - updating purchase order', ['purchase_order_id' => $purchaseOrder->id, 'fields' => array_keys($request->all())]);
        $data = $request->validate($this->rules(updating: true), $this->validationMessages());

        $purchaseOrder->update([
            'supplier_id' => $data['supplier_id'] ?? $purchaseOrder->supplier_id,
            'delivery_to' => array_key_exists('delivery_to', $data) ? $data['delivery_to'] : $purchaseOrder->delivery_to,
            'comments' => array_key_exists('comments', $data) ? $data['comments'] : $purchaseOrder->comments,
        ]);

        if (isset($data['lines'])) {
            $this->replaceLines($purchaseOrder, $data['lines']);
        }

        $this->calculateTotals($purchaseOrder);
        $purchaseOrder->refresh();

        Log::debug(__METHOD__ . ' - updated purchase order', ['purchase_order_id' => $purchaseOrder->id]);
        return response()->json($purchaseOrder->load(['supplier', 'warehouse', 'user', 'lines.product']));
    }

    public function destroy(PurchaseOrder $purchaseOrder): JsonResponse
    {
        Log::debug(__METHOD__ . ' - deleting purchase order', ['purchase_order_id' => $purchaseOrder->id]);
        $purchaseOrder->lines()->delete();
        $purchaseOrder->delete();

        Log::debug(__METHOD__ . ' - deleted purchase order', ['purchase_order_id' => $purchaseOrder->id]);
        return response()->json(['message' => 'Purchase order deleted']);
    }

    public function approve(Request $request, PurchaseOrder $purchaseOrder): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasRole(RoleName::SYSTEM_ADMIN->value)) {
            Log::warning(__METHOD__ . ' - forbidden purchase order approval attempt', ['user_id' => $user?->id, 'purchase_order_id' => $purchaseOrder->id]);
            return response()->json(['message' => 'Forbidden'], 403);
        }

        Log::debug(__METHOD__ . ' - starting purchase order approval', ['user_id' => $user->id, 'purchase_order_id' => $purchaseOrder->id]);
        $purchaseOrder->load(['supplier', 'warehouse', 'user', 'lines.product']);
        $supplierEmail = $purchaseOrder->supplier?->email;

        if (! filter_var($supplierEmail, FILTER_VALIDATE_EMAIL)) {
            Log::warning(__METHOD__ . ' - approval rejected because supplier email is invalid', ['purchase_order_id' => $purchaseOrder->id]);
            return response()->json(['message' => 'Supplier does not have a valid email address'], 422);
        }

        $this->calculateTotals($purchaseOrder);

        $purchaseOrder->approver_id = $user->id;
        $purchaseOrder->approved_at = now();
        $purchaseOrder->status = 'approved';

        $temporaryPdfPath = null;
        try {
            $temporaryPdfPath = tempnam(sys_get_temp_dir(), 'purchase-order-');
            if ($temporaryPdfPath === false) {
                throw new \RuntimeException('Unable to create a temporary file for the purchase order PDF.');
            }

            $pdf = Pdf::loadView('emails.purchase_order', ['order' => $purchaseOrder]);
            file_put_contents($temporaryPdfPath, $pdf->output());
            Log::debug(__METHOD__ . ' - generated purchase order PDF', ['purchase_order_id' => $purchaseOrder->id]);

            $pdfName = 'purchase-order-' . $purchaseOrder->id . '.pdf';
            $uploadedPdf = new UploadedFile($temporaryPdfPath, $pdfName, 'application/pdf', null, true);
            $storedPdfPath = $this->writeToDisk($uploadedPdf, (string) $purchaseOrder->id);

            if (! $storedPdfPath) {
                throw new \RuntimeException('Unable to upload the purchase order PDF to S3.');
            }
            Log::debug(__METHOD__ . ' - uploaded purchase order PDF', ['purchase_order_id' => $purchaseOrder->id]);

            $this->saveDocument($storedPdfPath, $purchaseOrder->id, 'PurchaseOrder', $uploadedPdf, 'purchase-order');

            $purchaseOrder->save();

            Mail::to($supplierEmail)->queue(new PurchaseOrderApproved($purchaseOrder, $storedPdfPath));
            Log::debug(__METHOD__ . ' - queued supplier approval email', ['purchase_order_id' => $purchaseOrder->id]);
        } catch (\Throwable $e) {
            Log::error('Failed to approve purchase order or queue supplier email.', [
                'purchase_order_id' => $purchaseOrder->id,
                'exception' => $e::class,
            ]);

            return response()->json(['message' => 'Unable to approve the purchase order and queue its email'], 500);
        } finally {
            if ($temporaryPdfPath && file_exists($temporaryPdfPath)) {
                @unlink($temporaryPdfPath);
            }
        }

        return response()->json([
            'message' => 'Purchase order approved and email queued',
            'purchase_order' => $purchaseOrder->load(['supplier', 'approver']),
        ]);
    }

    private function rules(bool $updating = false): array
    {
        $present = $updating ? 'sometimes' : 'required';

        return [
            'supplier_id' => [$present, 'integer', Rule::exists(DimSupplier::class, 'id')],
            'delivery_to' => [$present, 'integer', Rule::exists(DimWarehouse::class, 'id')],
            'comments' => ['nullable', 'string'],
            'lines' => [$present, 'array', 'min:1'],
            'lines.*.product_id' => [$updating ? 'required_with:lines' : 'required', 'integer', Rule::exists(Product::class, 'id')],
            'lines.*.quantity' => [$updating ? 'required_with:lines' : 'required', 'integer', 'min:1'],
            'lines.*.unit_price' => [$updating ? 'required_with:lines' : 'required', 'numeric', 'min:0'],
            'lines.*.discount_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.vat_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    private function validationMessages(): array
    {
        return [
            'supplier_id.exists' => 'Select a supplier from the list.',
            'delivery_to.exists' => 'Select a warehouse for delivery.',
            'lines.*.product_id.exists' => 'Each line needs a product from the catalogue.',
            'lines.required' => 'Add at least one purchase-order line.',
            'lines.min' => 'Add at least one purchase-order line.',
        ];
    }

    private function replaceLines(PurchaseOrder $order, array $lines): void
    {
        $order->lines()->delete();

        foreach ($lines as $line) {
            $qty = (int) $line['quantity'];
            $unit = (float) $line['unit_price'];
            $discount = isset($line['discount_percentage']) ? (float) $line['discount_percentage'] : 0.0;
            $vat = isset($line['vat_percentage']) ? (float) $line['vat_percentage'] : 0.0;
            $valueEx = $qty * $unit * (1 - ($discount / 100.0));
            $valueInc = $valueEx * (1 + ($vat / 100.0));

            PurchaseOrderLine::create([
                'purchase_order_id' => $order->id,
                'product_id' => $line['product_id'],
                'quantity' => $qty,
                'unit_price' => $unit,
                'discount_percentage' => $discount,
                'vat_percentage' => $vat,
                'value_ex_vat' => $valueEx,
                'value_inc_vat' => $valueInc,
            ]);
        }
    }

    protected function calculateTotals(PurchaseOrder $order): void
    {
        $order->load('lines');
        $totalEx = 0.0;
        $totalInc = 0.0;
        foreach ($order->lines as $line) {
            $totalEx += (float) $line->value_ex_vat;
            $totalInc += (float) $line->value_inc_vat;
        }
        $order->total_ex_vat = $totalEx;
        $order->total_inc_vat = $totalInc;
        $order->total_vat = $totalInc - $totalEx;
        $order->save();
    }

    public function saveDocument(string $filename, int $ownerId, string $owerType, UploadedFile|File $document, string $docType)
    {
        Log::debug(__METHOD__ . ' : bof ');

        Document::firstOrCreate(
            [
                'owner_id' => $ownerId,
                'owner_type' => $owerType,
                'name' => $document->getClientOriginalName(),
                'filename' => $filename,
                'size' => filesize($document->getPathname()),
                'doc_type' => $docType,
                'file_ext' => $document->extension(),
            ]
        );

        Log::debug(__METHOD__ . ' - saved document metadata', ['owner_type' => $owerType, 'owner_id' => $ownerId, 'doc_type' => $docType]);
    }

    public function writeToDisk(UploadedFile|File $upload, string $purchaseOrderId): ?string
    {
        Log::debug(__METHOD__ . ' bof: ');

        try {
            $fileName = Storage::disk('s3-private')->putFileAs(
                'purchase-orders/' . $purchaseOrderId,
                $upload,
                $upload->getClientOriginalName()
            );
        } catch (\Throwable $exception) {
            Log::error(__METHOD__ . ' - failed to upload purchase order file', [
                'purchase_order_id' => $purchaseOrderId,
                'exception' => $exception::class,
            ]);
            return null;
        }

        Log::debug(__METHOD__ . ' - uploaded purchase order file', ['purchase_order_id' => $purchaseOrderId]);
        return $fileName ?: null;
    }
}
