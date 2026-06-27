<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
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
                'min:3',
                'max:100',
                'regex:/^[a-zA-Z0-9_]+$/',
                'unique:users,username',
            ],
            'email' => [
                'required',
                'email:rfc,dns',
                'max:255',
            ],
            'password' => [
                'required',
                'string',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols()
                    ->uncompromised(),  // Checks against HaveIBeenPwned
                'confirmed',
            ],
            'fullname' => [
                'required',
                'string',
                'max:150',
                'regex:/^[a-zA-Z\s\.\-]+$/',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => strip_tags(trim($this->username ?? '')),
            'fullname' => strip_tags(trim($this->fullname ?? '')),
            'email'    => strtolower(trim($this->email ?? '')),
        ]);
    }
}