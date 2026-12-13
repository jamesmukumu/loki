<?php

namespace App\Http\Requests;

use App\EnquiryService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConsultationIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['pending', 'resolved'])],
            'service' => ['nullable', Rule::enum(EnquiryService::class)],
        ];
    }
}
