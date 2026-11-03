<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\Document;
use App\Models\DimCustomer;
use App\Models\DimWarehouse;
use App\Services\PricingService;
use App\Services\StockLedger;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\File;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ProductController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Product::class);

        Log::debug(__METHOD__ . ' - listing products');

        $products = Product::with('category')->withOnHand()->paginate(25);

        Log::debug(__METHOD__ . ' - listed products', [
            'count' => $products->count(),
        ]);

        return ProductResource::collection($products)->response();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $this->authorize('create', Product::class);

        $validated = $request->validated();

        Log::debug(__METHOD__ . ' - creating product', $validated);

        $product = Product::create($validated);

        /*
        |--------------------------------------------------------------------------
        | Handle Product Images
        |--------------------------------------------------------------------------
        */

        $images = [];

        $imageFields = [
            'image_1',
            'image_2',
            'image_3',
            'image_4',
        ];

        foreach ($imageFields as $field) {
            if ($request->hasFile($field)) {
                $image = $request->file($field);

                $filename = $this->writeToDisk(
                    $image,
                    $product->id
                );

                if (!$filename) {
                    Log::error(
                        __METHOD__ . ' - failed to upload image',
                        [
                            'field' => $field,
                            'product_id' => $product->id,
                        ]
                    );

                    continue;
                }

                $this->saveDocument(
                    $filename,
                    $product->id,
                    'Product',
                    $image,
                    'image'
                );

                $images[] = $filename;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Update Product Images
        |--------------------------------------------------------------------------
        */

        if (!empty($images)) {
            Log::debug(
                __METHOD__ . ' - updating product with images',
                [
                    'product_id' => $product->id,
                    'images' => $images,
                ]
            );

            $product->update([
                'images' => $images,
            ]);
        }

        Log::debug(
            __METHOD__ . ' - created product',
            [
                'product_id' => $product->id,
            ]
        );

        return (new ProductResource(
            $product->refresh()
        ))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product): JsonResponse
    {
        $this->authorize('view', $product);

        Log::debug(
            __METHOD__ . ' - loading product',
            [
                'product_id' => $product->id,
            ]
        );

        $product->load('category');

        Log::debug(
            __METHOD__ . ' - loaded product',
            [
                'product_id' => $product->id,
            ]
        );

        return (new ProductResource(
            $product
        ))->response();
    }

    /**
     * Preview the selling price of a product
     * for a specific customer.
     *
     * Example:
     *
     * GET /api/products/15/price?customer_id=100
     */
    public function price(
        Request $request,
        int $productId,
        PricingService $pricingService
    ): JsonResponse {
        /*
        |--------------------------------------------------------------------------
        | Validate Request
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'customer_id' => [
                'required',
                'integer',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Find Product
        |--------------------------------------------------------------------------
        */

        $product = Product::findOrFail(
            $productId
        );

        /*
        |--------------------------------------------------------------------------
        | Authorize Product Access
        |--------------------------------------------------------------------------
        */

        $this->authorize(
            'view',
            $product
        );

        /*
        |--------------------------------------------------------------------------
        | Find Customer
        |--------------------------------------------------------------------------
        */

        $customer = DimCustomer::findOrFail(
            $validated['customer_id']
        );

        /*
        |--------------------------------------------------------------------------
        | Determine Customer Price
        |--------------------------------------------------------------------------
        */

        try {
            $pricing = $pricingService->getProductPrice(
                $product,
                $customer
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Return Price Preview
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'product_id' => $product->id,
            'customer_id' => $customer->id,
            'pricing_tier' => $pricing['tier'],
            'unit_price' => $pricing['price'],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        UpdateProductRequest $request,
        $id
    ): JsonResponse {
        $product = Product::findOrFail($id);

        $this->authorize(
            'update',
            $product
        );

        $data = $request->validated();
        $stock = array_key_exists('stock', $data) ? $data['stock'] : null;
        $warehouseId = array_key_exists('warehouse_id', $data) ? $data['warehouse_id'] : null;
        unset($data['stock'], $data['warehouse_id']);

        Log::debug(
            __METHOD__ . ' - updating product',
            [
                'product_id' => $product->id,
                'data' => $data,
                'stock' => $stock,
            ]
        );

        if ($data !== []) {
            $product->update($data);
        }

        /*
        |--------------------------------------------------------------------------
        | Handle Product Images
        |--------------------------------------------------------------------------
        */

        $images = [];

        $imageFields = [
            'image_1',
            'image_2',
            'image_3',
            'image_4',
        ];

        foreach ($imageFields as $field) {
            if ($request->hasFile($field)) {
                $image = $request->file($field);

                $filename = $this->writeToDisk(
                    $image,
                    $product->id
                );

                if (!$filename) {
                    Log::error(
                        __METHOD__ . ' - failed to upload image',
                        [
                            'field' => $field,
                            'product_id' => $product->id,
                        ]
                    );

                    continue;
                }

                $this->saveDocument(
                    $filename,
                    $product->id,
                    'Product',
                    $image,
                    'image'
                );

                $images[] = $filename;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Update Product Images
        |--------------------------------------------------------------------------
        */

        if (!empty($images)) {
            Log::debug(
                __METHOD__ . ' - updating product with images',
                [
                    'product_id' => $product->id,
                    'images' => $images,
                ]
            );

            $product->update([
                'images' => $images,
            ]);
        }

        if ($stock !== null) {
            $warehouse = DimWarehouse::findOrFail($warehouseId);
            if (! $warehouse->is_active) {
                throw ValidationException::withMessages([
                    'warehouse_id' => 'Choose an active warehouse.',
                ]);
            }
            app(StockLedger::class)->setOnHand($product, (float) $stock, (int) $warehouse->id);
        }

        Log::debug(
            __METHOD__ . ' - updated product',
            [
                'product_id' => $product->id,
            ]
        );

        return (new ProductResource(
            $product->refresh()
        ))->response();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product): JsonResponse
    {
        $this->authorize(
            'delete',
            $product
        );

        Log::debug(
            __METHOD__ . ' - deleting product',
            [
                'product_id' => $product->id,
            ]
        );

        $product->delete();

        Log::debug(
            __METHOD__ . ' - deleted product',
            [
                'product_id' => $product->id,
            ]
        );

        return response()->json([
            'message' => 'Product deleted successfully',
        ]);
    }

    /**
     * Save document metadata.
     */
    public function saveDocument(
        string $filename,
        int $ownerId,
        string $owerType,
        UploadedFile|File $document,
        string $docType
    ) {
        Log::debug(
            __METHOD__ . ' : bof '
        );

        Document::firstOrCreate([
            'owner_id' => $ownerId,
            'owner_type' => $owerType,
            'name' => $document->getClientOriginalName(),
            'filename' => $filename,
            'size' => filesize(
                $document->getPathname()
            ),
            'doc_type' => $docType,
            'file_ext' => $document->extension(),
        ]);

        Log::debug(
            __METHOD__ . ' : eof '
        );
    }

    /**
     * Write uploaded product file to S3.
     */
    public function writeToDisk(
        UploadedFile|File $upload,
        string $ownerId
    ): string {
        Log::debug(
            __METHOD__ . ' bof: '
        );

        $fileName = '';

        try {
            $fileName = Storage::disk(
                's3-private'
            )->putFileAs(
                'products/' . $ownerId,
                $upload,
                $upload->getClientOriginalName()
            );
        } catch (\Throwable $exception) {
            Log::error(
                'message: ' .
                print_r(
                    $exception->getMessage(),
                    true
                )
            );
        }

        Log::debug(
            __METHOD__ . ' eof: '
        );

        return $fileName;
    }
}