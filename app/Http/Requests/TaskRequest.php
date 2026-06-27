<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'description' => 'required|string|max:5000',
            'assigned_to' => 'required|integer|exists:users,id',
            'status'      => 'sometimes|integer|in:1,2,3,4',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'description' => strip_tags(trim($this->description ?? '')),
        ]);
    }
}