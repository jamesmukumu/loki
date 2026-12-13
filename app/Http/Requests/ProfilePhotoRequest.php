<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProfilePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'profile_photo' => ['bail', 'required', 'file', 'image', 'mimes:jpg,jpeg,png', 'extensions:jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'profile_photo.required' => 'Choose a profile picture to upload.',
            'profile_photo.image' => 'The profile picture must be a valid JPG or PNG image.',
            'profile_photo.mimes' => 'The profile picture must be a JPG or PNG image.',
            'profile_photo.extensions' => 'The profile picture must have a .jpg, .jpeg or .png extension.',
            'profile_photo.max' => 'The profile picture must not be larger than 2 MB.',
        ];
    }
}
