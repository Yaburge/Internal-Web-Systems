<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-zA-Z0-9_]+$/',  // Alphanumeric + underscore only
            ],  
            'password' => [
                'required',
                'string',
                'min:1',
                'max:255',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'username.regex' => 'Username may only contain letters, numbers, and underscores.',
        ];
    }

    // Strip any HTML/script from username
    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => strip_tags(trim($this->username ?? '')),
        ]);
    }
}