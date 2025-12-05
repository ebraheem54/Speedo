<?php

namespace App\Http\Requests\Stores;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStoreRequest extends FormRequest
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
            'name' => 'sometimes|string|max:255',
            'photos' => 'nullable|array',
            'photos.*' => 'image|mimes:jpg,jpeg,png,gif|max:2048',
            'location_id' => 'sometimes|exists:locations,id',
            'description' => 'sometimes|string'
        ];
    }

    public function messages()
    {
        return [
            'location_id.exists' => 'The selected location does not exist.',

        ];
    }
}
