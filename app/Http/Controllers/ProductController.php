<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\Document;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\File;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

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

        $products = Product::with('category')->paginate(25);

        Log::debug(__METHOD__ . ' - listed products', ['count' => $products->count()]);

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

        // Handle image uploads (up to 4 named fields)
        $images = [];
        $imageFields = ['image_1', 'image_2', 'image_3', 'image_4'];
        foreach ($imageFields as $field) {
            if ($request->hasFile($field)) {
                $image = $request->file($field);
                // Upload to S3 and get filename
                $filename = $this->writeToDisk($image, $product->id);

                if (!$filename) {
                    Log::error(__METHOD__ . ' - failed to upload image', ['field' => $field, 'product_id' => $product->id]);
                    continue; // Skip saving document metadata if upload failed
                }

                // Save document metadata to DB
                $this->saveDocument($filename, $product->id, 'Product', $image, 'image');

                // Collect filename for product's images array
                $images[] = $filename;
            }
        }

        // Update product with images array (only if any images were uploaded)
        if (!empty($images)) {
            Log::debug(__METHOD__ . ' - updating product with images', ['product_id' => $product->id, 'images' => $images]);
            $product->update(['images' => $images]);
        }

        Log::debug(__METHOD__ . ' - created product', ['product_id' => $product->id]);

        return (new ProductResource($product->refresh()))->response()->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product): JsonResponse
    {
        $this->authorize('view', $product);

        Log::debug(__METHOD__ . ' - loading product', ['product_id' => $product->id]);

        $product->load('category');

        Log::debug(__METHOD__ . ' - loaded product', ['product_id' => $product->id]);

        return (new ProductResource($product))->response();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, $id): JsonResponse
    {
        $product = Product::findOrFail($id);
        $this->authorize('update', $product);

        $data = $request->validated();
        Log::debug(__METHOD__ . ' - updating product', ['product_id' => $product->id, 'data' => $data]);

        $product->update($data);

        // Handle image uploads (up to 4 named fields)
        $images = [];
        $imageFields = ['image_1', 'image_2', 'image_3', 'image_4'];
        foreach ($imageFields as $field) {
            if ($request->hasFile($field)) {
                $image = $request->file($field);
                // Upload to S3 and get filename
                $filename = $this->writeToDisk($image, $product->id);

                if (!$filename) {
                    Log::error(__METHOD__ . ' - failed to upload image', ['field' => $field, 'product_id' => $product->id]);
                    continue; // Skip saving document metadata if upload failed
                }

                // Save document metadata to DB
                $this->saveDocument($filename, $product->id, 'Product', $image, 'image');

                // Collect filename for product's images array
                $images[] = $filename;
            }
        }

        // Update product with images array (only if any images were uploaded)
        if (!empty($images)) {
            Log::debug(__METHOD__ . ' - updating product with images', ['product_id' => $product->id, 'images' => $images]);
            $product->update(['images' => $images]);
        }

        Log::debug(__METHOD__ . ' - updated product', ['product_id' => $product->id]);

        return (new ProductResource($product))->response();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product): JsonResponse
    {
        $this->authorize('delete', $product);

        Log::debug(__METHOD__ . ' - deleting product', ['product_id' => $product->id]);

        $product->delete();

        Log::debug(__METHOD__ . ' - deleted product', ['product_id' => $product->id]);

        return response()->json(['message' => 'Product deleted successfully']);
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

        Log::debug(__METHOD__ . ' : eof ');
    }

    public function writeToDisk(UploadedFile|File $upload, string $ownerId): string
    {
        Log::debug(__METHOD__ . ' bof: ');

        try {
            $fileName = Storage::disk('s3-private')->putFileAs(
                'products/' . $ownerId,
                $upload,
                $upload->getClientOriginalName()
            );
        } catch (\Throwable $exception) {
            Log::error('message: ' . print_r($exception->getMessage(), true));
        }

        Log::debug(__METHOD__ . ' eof: ');
        return $fileName;
    }
}
