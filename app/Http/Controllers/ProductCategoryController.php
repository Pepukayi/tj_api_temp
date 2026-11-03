<?php

namespace App\Http\Controllers;

use App\Models\ProductCategory;
use App\Models\Product;
use App\Http\Requests\StoreProductCategoryRequest;
use App\Http\Requests\UpdateProductCategoryRequest;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class ProductCategoryController extends Controller
{
    use AuthorizesRequests;
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', ProductCategory::class);

        Log::debug(__METHOD__ . ' - listing product categories');
        $categories = ProductCategory::with('parent')->paginate(25);

        Log::debug(__METHOD__ . ' - listed product categories', ['count' => $categories->count()]);
        return response()->json($categories);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductCategoryRequest $request): JsonResponse
    {
        $this->authorize('create', ProductCategory::class);

        Log::debug(__METHOD__ . ' - creating product category', ['fields' => array_keys($request->validated())]);

        $category = ProductCategory::create($request->validated());

        Log::debug(__METHOD__ . ' - created product category', ['category_id' => $category->id]);

        return response()->json($category, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(ProductCategory $productCategory): JsonResponse
    {
        $this->authorize('view', $productCategory);

        Log::debug(__METHOD__ . ' - loading category', ['category_id' => $productCategory->id]);

        $productCategory->load(['parent', 'children']);

        Log::debug(__METHOD__ . ' - loaded', ['category_id' => $productCategory->id]);

        return response()->json($productCategory);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductCategoryRequest $request, ProductCategory $productCategory): JsonResponse
    {
        $this->authorize('update', $productCategory);

        $data = $request->validated();

        Log::debug(__METHOD__ . ' - updating category', ['category_id' => $productCategory->id, 'fields' => array_keys($data)]);

        if (isset($data['parent_category_id']) && $data['parent_category_id'] == $productCategory->id) {
            Log::warning(__METHOD__ . ' - rejected self-parent assignment', ['category_id' => $productCategory->id]);
            return response()->json(['error' => 'Category cannot be its own parent'], 422);
        }

        $productCategory->update($data);

        Log::debug(__METHOD__ . ' - updated product category', ['category_id' => $productCategory->id]);

        return response()->json($productCategory);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ProductCategory $productCategory): JsonResponse
    {
        $this->authorize('delete', $productCategory);

        Log::debug(__METHOD__ . ' - deleting category', ['category_id' => $productCategory->id]);

        if ($productCategory->children()->exists()) {
            Log::warning(__METHOD__ . ' - rejected category deletion with children', ['category_id' => $productCategory->id]);
            return response()->json(['error' => 'Cannot delete category that has child categories'], 422);
        }

        if (Product::where('category_id', $productCategory->id)->exists()) {
            Log::warning(__METHOD__ . ' - rejected category deletion with products', ['category_id' => $productCategory->id]);
            return response()->json(['error' => 'Cannot delete category that has associated products'], 422);
        }

        $productCategory->delete();

        Log::debug(__METHOD__ . ' - deleted product category', ['category_id' => $productCategory->id]);

        return response()->json(['message' => 'Product category deleted successfully']);
    }
}
