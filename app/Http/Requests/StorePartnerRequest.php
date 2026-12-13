<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StorePartnerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:255', Rule::unique('partners', 'name')->ignore($this->route('partner'))],
            'slug' => ['bail', 'required', 'string', 'max:255', Rule::unique('partners', 'slug')->ignore($this->route('partner'))],
            'website_link' => ['required', 'url:http,https', 'max:255', Rule::unique('partners', 'website_link')->ignore($this->route('partner'))],
            'contact_email' => ['required', 'email', 'max:255', Rule::unique('partners', 'contact_email')->ignore($this->route('partner'))],
            'contact_phone' => ['required', 'string', 'max:40', 'regex:/^\+?[0-9 ()\-]{5,40}$/', Rule::unique('partners', 'contact_phone')->ignore($this->route('partner'))],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');
        $this->merge(['slug' => is_string($name) ? Str::slug($name) : '']);
    }
}
