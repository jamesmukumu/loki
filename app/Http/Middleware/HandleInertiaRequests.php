<?php

namespace App\Http\Middleware;

use App\Models\contacts;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'contactDetails' => fn () => contacts::query()->first()?->only(contacts::PUBLIC_FIELDS),
            'contactSetupRequired' => fn () => ($user?->can('access-admin') ?? false) && ! contacts::query()->exists(),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'enquiryReference' => fn () => $request->session()->get('enquiryReference'),
            ],
            'theme' => [
                'preference' => in_array($request->cookie('loki-theme'), ['light', 'dark', 'system'], true)
                    ? $request->cookie('loki-theme') : 'system',
            ],
            'auth' => [
                'user' => $user ? [
                    ...$user->toArray(),
                    'profile_photo_url' => $user->profile_photo
                        ? route('profile.photo.show', ['v' => hash('sha256', $user->profile_photo)])
                        : null,
                ] : null,
            ],
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
        ];
    }
}
