<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfilePhotoRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProfilePhotoController extends Controller
{
    public function show(Request $request): StreamedResponse
    {
        $path = $request->user()->profile_photo;
        $disk = Storage::disk('local');

        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(ProfilePhotoRequest $request): RedirectResponse
    {
        $path = $request->file('profile_photo')->store('profilephotos', 'local');

        if ($path === false) {
            throw ValidationException::withMessages([
                'profile_photo' => 'The profile picture could not be saved. Please try again.',
            ]);
        }

        $user = $request->user();
        $previousPath = $user->profile_photo;
        $user->profile_photo = $path;

        try {
            $user->save();
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        if ($previousPath) {
            Storage::disk('local')->delete($previousPath);
        }

        return to_route('profile.edit')->with('success', 'Profile picture updated.');
    }
}
