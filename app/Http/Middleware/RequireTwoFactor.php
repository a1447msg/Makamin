<?php

namespace App\Http\Middleware;

use App\Support\Access;
use App\Support\Role;
use Closure;
use Illuminate\Http\Request;

/** MFA إلزامي للمشرفين حيث يتاح (لا يطبق على حسابات العرض التوضيحية). */
class RequireTwoFactor
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && config('makamin.require_mfa_for_staff') && ! $user->is_demo
            && Access::hasRole($user, Role::STAFF)
            && ! $user->two_factor_confirmed_at
            && ! $request->routeIs('two-factor.*', 'logout')) {
            return redirect()->route('two-factor.setup')->with('warning', 'يجب تفعيل المصادقة الثنائية لحسابك الإداري.');
        }
        if ($user && $user->two_factor_confirmed_at && ! session('two_factor_passed')
            && ! $request->routeIs('two-factor.*', 'logout')) {
            return redirect()->route('two-factor.challenge');
        }

        return $next($request);
    }
}
