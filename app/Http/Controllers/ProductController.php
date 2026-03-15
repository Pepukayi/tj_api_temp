<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        Log::debug(__METHOD__ . ' - listing products');

        $products = Product::with('category')->paginate(25);

        Log::debug(__METHOD__ . ' - listed products', ['count' => $products->count()]);

        return response()->json($products);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $validated = $request->validated();
        Log::debug(__METHOD__ . ' - creating product', $validated);

        $product = Product::create($validated);

        Log::debug(__METHOD__ . ' - created product', ['product_id' => $product->id]);

        return response()->json($product, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product): JsonResponse
    {
        Log::debug(__METHOD__ . ' - loading product', ['product_id' => $product->id]);

        $product->load('category');

        Log::debug(__METHOD__ . ' - loaded product', ['product_id' => $product->id]);

        return response()->json($product);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $data = $request->validated();
        Log::debug(__METHOD__ . ' - updating product', ['product_id' => $product->id, 'data' => $data]);

        $product->update($data);

        Log::debug(__METHOD__ . ' - updated product', ['product_id' => $product->id]);

        return response()->json($product);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product): JsonResponse
    {
        Log::debug(__METHOD__ . ' - deleting product', ['product_id' => $product->id]);

        $product->delete();

        Log::debug(__METHOD__ . ' - deleted product', ['product_id' => $product->id]);

        return response()->json(['message' => 'Product deleted successfully']);
    }
}
