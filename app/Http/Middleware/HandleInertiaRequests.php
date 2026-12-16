<?php

namespace App\Http\Middleware;

use App\Models\Role;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Throwable;

class HandleInertiaRequests extends Middleware
{
    /**
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => function () use ($request): array {
                $user =$request->user();

                if (! $user) {
                    return [
                        'user' => null,
                        'permissions' => [],
                    ];
                }

                $user->loadMissing('roles:id,name,slug');

                return [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'status' => $user->status,
                        'is_super_admin' => (bool) $user->is_super_admin,
                        'roles' => $user->roles->map(fn (Role$role): array => [
                            'id' => $role->id,
                            'name' => $role->name,
                            'slug' => $role->slug,
                        ])->values()->all(),
                    ],
                    'permissions' => $user->permissionKeys(),
                ];
            },
            'siteSettings' => function (): array {
                try {
                    return SiteSetting::allAsMap();
                } catch (Throwable) {
                    $fallback = [];
                    foreach (SiteSetting::defaults() as $key => $definition) {
                        $fallback[$key] = $definition['value'];
                    }

                    $fallback['running_text_enabled'] = filter_var(
                        $fallback['running_text_enabled'] ?? true,
                        FILTER_VALIDATE_BOOLEAN
                    );

                    return $fallback;
                }
            },
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}