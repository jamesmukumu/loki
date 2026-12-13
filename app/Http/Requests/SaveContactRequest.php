<?php

namespace App\Http\Requests;

use App\Models\contacts;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveContactRequest extends FormRequest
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
            'primary_phone_number' => ['required', 'string', 'max:40', 'regex:/^\+?[0-9 ()\-]{5,40}$/'],
            'secondary_phone_number' => ['nullable', 'string', 'max:40', 'regex:/^\+?[0-9 ()\-]{5,40}$/'],
            'email' => ['required', 'email', 'max:255'],
            'office_location' => ['required', 'string', 'max:255'],
            'social_media_accounts' => ['present', 'array', 'list', 'max:20'],
            'social_media_accounts.*' => ['required', 'array:name,link,icon'],
            'social_media_accounts.*.name' => ['required', 'string', 'max:80'],
            'social_media_accounts.*.link' => ['required', 'url:http,https', 'max:2048'],
            'social_media_accounts.*.icon' => ['required', Rule::in(contacts::SOCIAL_ICONS)],
        ];
    }
}
