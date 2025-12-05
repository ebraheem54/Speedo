<?php

namespace App\Http\Requests\Users;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UserRequest extends FormRequest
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
            'first_name' => ['nullable', 'string', 'max:225'],
            'last_name' => ['nullable', 'string', 'max:225'],
            'birthdate' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'in:male,female'],
            'phone_number' => [
                'nullable',
                'regex:/^09\d{8}$/',
                'unique:users,phone_number,' . auth()->id(),
            ],

            'current_password' => ['required_with:email,phone_number', 'string'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ];


    }

    public function messages()
    {
        return [

            'password.confirmed' => 'The password confirmation does not match.',
            'gender.in' => 'The gender must be either male or female.',
            'password.min' => 'The password must be at least 8 characters.',
            'phone.numeric' => 'The phone number must consist of digits only.',
            'current_password' => 'the current password is required while you update email or phone '
        ];
    }

}
