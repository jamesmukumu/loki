<?php

namespace App\Http\Controllers;

use App\AuditLogger;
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
            AuditLogger::event('upload.failed', ['resource_type' => 'users', 'outcome' => 'storage_failed'], 'error');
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
            $this->removePhoto($path, $user->id);

            throw $exception;
        }

        if ($previousPath) {
            $this->removePhoto($previousPath, $user->id);
        }
        AuditLogger::event('upload.saved', ['resource_type' => 'users', 'resource_id' => $user->id, 'outcome' => 'saved']);

        return to_route('profile.edit')->with('success', 'Profile picture updated.');
    }

    private function removePhoto(string $path, int $userId): void
    {
        try {
            if (! Storage::disk('local')->delete($path)) {
                throw new \RuntimeException('Profile photo cleanup failed.');
            }
        } catch (Throwable $exception) {
            AuditLogger::event('upload.cleanup_failed', ['resource_type' => 'users', 'resource_id' => $userId, ...AuditLogger::exceptionContext($exception)], 'error');
        }
    }
}
