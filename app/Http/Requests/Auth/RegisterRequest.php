<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;


class RegisterRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'first_name' => ['required', 'string', 'max:225'],
            'last_name' => ['required', 'string', 'max:225'],
            'birthdate' => ['required', 'date', 'before:today'],
            'profile_photo' => ['nullable', 'mimes:jpeg,png,jpg,gif'],
            'gender' => ['nullable', 'in:male,female'],
            'phone_number' => ['required', 'regex:/^09\d{8}$/', 'unique:users,phone_number', 'max:10'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],

        ];
    }

    public function messages()
    {
        return [
            'phone_number.required' => 'please enter your  phone_number',
            'phone.numeric' => 'The phone number must consist of digits only.',
            '            phone_number.unique' => 'This phone number is already registered.',
            'password.confirmed' => 'The password confirmation does not match.',
            'password.required' => 'The password field is required.',
            'password.min' => 'The password must be at least 8 characters.',
            'is_admin.required' => 'Please select a user role   .',
            'gender.in' => 'The gender must be either male or female.',

        ];
    }
}
