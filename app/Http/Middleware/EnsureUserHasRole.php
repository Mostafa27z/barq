<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'لازم تسجل دخول الأول.',
                ], 401);
            }

            return redirect()->route('login');
        }

        if (! $user->is_active) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'الحساب ده موقوف حالياً، تواصل مع الإدارة.',
                ], 403);
            }

            auth()->logout();

            return redirect()->route('login')->withErrors([
                'login' => 'الحساب ده موقوف حالياً، تواصل مع الإدارة.',
            ]);
        }

        if (! empty($roles) && ! in_array($user->role, $roles, true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'معندكش صلاحية تدخل على الجزء ده.',
                ], 403);
            }

            abort(403, 'معندكش صلاحية تدخل على الصفحة دي.');
        }

        return $next($request);
    }
}
