<?php

namespace App\Http\Requests;

use App\Models\DimWarehouse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Only product_code enforces uniqueness (ignore current product id on update)
            'product_code' => 'sometimes|required|string|unique:products,product_code,' . $this->route('product'),

            // If present the following fields must not be empty
            'product_name' => 'sometimes|required|string',
            'barcode' => 'sometimes|required|string',
            'sku' => 'sometimes|required|string',
            'category_id' => 'sometimes|required|exists:product_categories,id',
            'brand' => 'sometimes|required|string',
            'unit_of_measure' => 'sometimes|required|string',
            'product_type' => 'sometimes|required|string',
            'is_serialized' => 'sometimes|boolean',
            'is_weighted' => 'sometimes|boolean',
            'tax_code' => 'sometimes|required|string',
            'tax_rate' => 'sometimes|required|numeric|min:0|max:100',
            'standard_cost' => 'sometimes|required|numeric|min:0',
            'list_price' => 'sometimes|required|numeric|min:0',

            // Customer pricing tiers
            'price_b' => 'sometimes|required|numeric|min:0',
            'price_c' => 'sometimes|required|numeric|min:0',
            'price_d' => 'sometimes|required|numeric|min:0',

            'stock' => 'sometimes|numeric|min:0',
            'warehouse_id' => ['required_with:stock', 'integer', Rule::exists(DimWarehouse::class, 'id')],
            'is_active' => 'sometimes|boolean',
            'source_system' => 'sometimes|required|string',
            'source_product_key' => 'sometimes|required|string',

            'image_1' => 'sometimes|file|image|mimes:jpeg,png,jpg,gif|max:2048',
            'image_2' => 'sometimes|file|image|mimes:jpeg,png,jpg,gif|max:2048',
            'image_3' => 'sometimes|file|image|mimes:jpeg,png,jpg,gif|max:2048',
            'image_4' => 'sometimes|file|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];
    }

    /**
     * Handle a failed validation attempt.
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $validator->errors()
        ], 422));
    }
}
