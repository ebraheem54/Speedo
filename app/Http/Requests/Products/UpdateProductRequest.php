<?php

namespace App\Http\Requests\Products;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'sometimes|string',
            'photos' => 'nullable|array',
            'photos.*' => 'image|mimes:jpg,jpeg,png,gif|max:2048',
            'description' => 'nullable|string',
            'barcode' => 'sometimes|string|unique:products,barcode',
            'category_id' => 'sometimes|exists:categories,id',
        ];
    }


    public function messages()
    {
        return [
            'barcode.unique' => 'This Barcode already exists.',
        ];
    }
}
