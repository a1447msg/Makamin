<?php

namespace App\Http\Middleware;

use App\Support\Access;
use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        abort_unless($user && Access::hasRole($user, $roles), 403, 'ليست لديك صلاحية الوصول إلى هذه الصفحة.');

        return $next($request);
    }
}
