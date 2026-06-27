<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subject'     => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'attachments'   => 'nullable|array|max:5',
            'attachments.*' => [
                'file',
                'mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,ppt,pptx',
                'max:10240',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'subject'     => strip_tags(trim($this->subject ?? '')),
            'description' => strip_tags(trim($this->description ?? '')),
        ]);
    }
}