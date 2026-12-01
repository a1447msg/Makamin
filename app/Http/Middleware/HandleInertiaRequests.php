<?php

namespace App\Http\Middleware;

use App\Models\AppNotification;
use App\Support\Access;
use App\Support\Role;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();
        $roles = $user ? Access::memberships($user)->pluck('role')->unique()->values()->all() : [];

        return array_merge(parent::share($request), [
            'app' => [
                'name' => config('makamin.name'), 'name_en' => config('makamin.name_en'), 'tagline' => config('makamin.tagline'),
                'association' => config('makamin.association'), 'owner' => config('makamin.owner'), 'owner_title' => config('makamin.owner_title'),
                'methodology_note' => config('makamin.methodology_note'), 'demo' => config('makamin.demo_mode'),
            ],
            'auth' => fn () => $user ? [
                'id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'roles' => $roles,
                'role_labels' => array_map(fn ($r) => Role::LABELS[$r] ?? $r, $roles),
                'is_admin' => in_array(Role::PLATFORM_ADMIN, $roles, true),
                'is_club_staff' => (bool) array_intersect($roles, [Role::CLUB_MANAGER, Role::PLATFORM_ADMIN]),
                'is_mentor' => in_array(Role::PRACTITIONER, $roles, true) || in_array(Role::EVALUATOR, $roles, true),
                'is_methodology' => in_array(Role::METHODOLOGY, $roles, true),
                'is_editor' => (bool) array_intersect($roles, [Role::CONTENT_EDITOR, Role::PLATFORM_ADMIN, Role::METHODOLOGY]),
                'is_beneficiary' => in_array(Role::BENEFICIARY, $roles, true),
                'unread' => AppNotification::where('user_id', $user->id)->whereNull('read_at')->count(),
            ] : null,
            'adminNav' => fn () => $user && Access::hasGlobal($user, [Role::PLATFORM_ADMIN, Role::METHODOLOGY, Role::CONTENT_EDITOR, Role::SUPPORT]) ? \App\Support\AdminNav::for($user) : null,
            'flash' => fn () => [
                'success' => $request->session()->get('success'), 'error' => $request->session()->get('error'), 'warning' => $request->session()->get('warning'), 'ai' => $request->session()->get('ai'), 'schema_errors' => $request->session()->get('schema_errors'),
            ],
        ]);
    }
}
