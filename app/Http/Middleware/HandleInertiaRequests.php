<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'role' => $request->user()?->role->value,
                'doctor' => fn () => $request->user()?->doctor ? [
                    'id' => $request->user()->doctor->id,
                    'name' => $request->user()->doctor->name,
                    'specialty' => $request->user()->doctor->specialty,
                ] : null,
                'clinic' => fn () => $request->user()?->clinic ? [
                    'id' => $request->user()->clinic->id,
                    'name' => $request->user()->clinic->name,
                    'subscription' => $request->user()->clinic->subscriptionSummary(),
                ] : null,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
