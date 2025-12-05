<?php

namespace App\Http\Requests\Orders;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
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
            'cart' => 'required|array',
            'cart.*.store_product_id' => 'required|integer|exists:store_products,id',
            'cart.*.quantity' => 'required|integer|min:1',
            'location_id' => 'required|integer|exists:locations,id',
            'payment_method' => 'required|in:credit_card,paypal,cash_on_delivery',
            'payment_nonce' => 'required_if:payment_method,credit_card', // For Square
        ];
    }
}
