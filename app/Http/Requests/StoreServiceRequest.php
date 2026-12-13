<?php

namespace App\Http\Requests;

use App\AuditLogger;
use App\AuditSanitizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class StoreServiceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $image = $this->file('image');

        Log::info($this->routeIs('services.update') ? 'Service update payload received.' : 'Service creation payload received.', [
            'user_id' => $this->user()?->id,
            'payload' => AuditSanitizer::payload($this->only(['name', 'description', 'is_published']), $this->route()?->getName()),
            'image' => $image instanceof UploadedFile ? AuditLogger::uploadContext($image) : null,
        ]);

        $name = $this->input('name');
        $this->merge(['service_slug' => is_string($name) ? Str::slug($name) : '']);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:255', 'unique:services,name'],
            'service_slug' => ['bail', 'required', 'string', 'max:255', 'unique:services,service_slug'],
            'description' => ['required', 'string', 'max:500'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_published' => ['sometimes', 'boolean'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        Log::warning($this->routeIs('services.update') ? 'Service update validation failed.' : 'Service creation validation failed.', [
            'user_id' => $this->user()?->id,
            'errors' => array_fill_keys($validator->errors()->keys(), 'rejected'),
        ]);

        parent::failedValidation($validator);
    }
}
