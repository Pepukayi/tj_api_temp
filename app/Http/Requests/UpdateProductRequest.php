<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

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
            'product_code' => 'sometimes|required|string|unique:products,product_code',
            'product_name' => 'sometimes|required|string',
            'barcode' => 'nullable|string',
            'sku' => 'sometimes|required|string|unique:products,sku',
            'category_id' => 'sometimes|required|exists:product_categories,id',
            'brand' => 'nullable|string',
            'unit_of_measure' => 'nullable|string',
            'product_type' => 'nullable|string',
            'is_serialized' => 'boolean',
            'is_weighted' => 'boolean',
            'tax_code' => 'nullable|string',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'standard_cost' => 'nullable|numeric|min:0',
            'list_price' => 'nullable|numeric|min:0',

            // Customer pricing tiers
            'price_b' => 'sometimes|required|numeric|min:0',
            'price_c' => 'sometimes|required|numeric|min:0',
            'price_d' => 'sometimes|required|numeric|min:0',

            'is_active' => 'boolean',
            'source_system' => 'sometimes|required|string',
            'source_product_key' => 'sometimes|required|string',

            'image_1' => 'nullable|file|image|mimes:jpeg,png,jpg,gif|max:2048',
            'image_2' => 'nullable|file|image|mimes:jpeg,png,jpg,gif|max:2048',
            'image_3' => 'nullable|file|image|mimes:jpeg,png,jpg,gif|max:2048',
            'image_4' => 'nullable|file|image|mimes:jpeg,png,jpg,gif|max:2048',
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