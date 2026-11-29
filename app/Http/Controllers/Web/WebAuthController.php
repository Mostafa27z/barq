<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class WebAuthController extends Controller
{
    public function showLogin(): Response|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return Inertia::render('Auth/Login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ], [
            'login.required' => 'لازم تكتب رقم الموبايل أو الإيميل.',
            'password.required' => 'لازم تكتب كلمة السر.',
        ]);

        $loginValue = trim($credentials['login']);

        $user = User::query()
            ->where('phone', $loginValue)
            ->orWhere(function ($q) use ($loginValue) {
                $q->whereNotNull('email')->where('email', $loginValue);
            })
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors([
                'login' => 'بيانات الدخول مش صح، راجع الموبايل أو الإيميل وكلمة السر.',
            ])->onlyInput('login');
        }

        if (! $user->is_active) {
            return back()->withErrors([
                'login' => 'الحساب ده موقوف حالياً، تواصل مع مدير النظام.',
            ])->onlyInput('login');
        }

        if (! $user->isWebAllowed()) {
            return back()->withErrors([
                'login' => 'لوحة التحكم دي للإدارة وخدمة العملاء والسواقين بس. العملاء والمشرفين بيستخدموا تطبيق الموبايل.',
            ])->onlyInput('login');
        }

        Auth::login($user, (bool) ($credentials['remember'] ?? false));
        $request->session()->regenerate();

        return $this->redirectByRole($user);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'تم تسجيل الخروج بنجاح.');
    }

    public function home(): RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        return $this->redirectByRole(Auth::user());
    }

    private function redirectByRole(User $user): RedirectResponse
    {
        return match ($user->role) {
            User::ROLE_ADMIN => redirect()->route('admin.dashboard'),
            User::ROLE_CUSTOMER_SERVICE => redirect()->route('cs.booking'),
            User::ROLE_DRIVER => redirect()->route('driver.trips'),
            default => redirect()->route('login'),
        };
    }
}
