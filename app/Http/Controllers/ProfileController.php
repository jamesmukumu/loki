<?php

namespace App\Http\Controllers;

use App\AuditLogger;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();
        AuditLogger::saved('profile.updated', $request->user());

        return Redirect::route('profile.edit')->with('success', 'Profile information updated.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();
        AuditLogger::event('profile.deleted', ['actor_id' => $user->id, 'resource_id' => $user->id, 'resource_type' => 'users', 'outcome' => 'deleted']);

        if ($user->profile_photo) {
            try {
                if (! Storage::disk('local')->delete($user->profile_photo)) {
                    throw new \RuntimeException('Profile photo cleanup failed.');
                }
            } catch (Throwable $exception) {
                AuditLogger::event('upload.cleanup_failed', ['resource_type' => 'users', 'resource_id' => $user->id, ...AuditLogger::exceptionContext($exception)], 'error');
            }
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
