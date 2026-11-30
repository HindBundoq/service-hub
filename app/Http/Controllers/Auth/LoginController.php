<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Rules\StrongPassword;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    










    use AuthenticatesUsers;

    




    protected function redirectTo(): string
    {
        return auth()->user()->role === 'vendor' ? route('vendor.profile') : route('home');
    }

    public function showLoginForm(Request $request)
    {
        $redirect = $request->query('redirect');

        // Remember the page the user came from, but only if it is on our own site.
        if (is_string($redirect) && $this->isOurPage($redirect)
            && ! in_array($redirect, [route('login'), route('register')], true)) {
            session()->put('url.intended', $redirect);
        }

        return view('auth.login');
    }

    protected function authenticated(Request $request, $user): ?RedirectResponse
    {
        if ($user->role === 'admin') {
            $intended = $request->session()->get('url.intended');

            // Admin goes back only to an admin page, otherwise to the dashboard.
            if (is_string($intended) && str_starts_with($intended, url('/admin'))) {
                return redirect()->intended(route('admin.dashboard'));
            }

            $request->session()->forget('url.intended');

            return redirect()->route('admin.dashboard');
        }

        return null;
    }

    private function isOurPage(string $url): bool
    {
        // Compare with a trailing "/" so "http://localhost.evil.com" does not pass.
        return $url === url('/') || str_starts_with($url, url('/') . '/');
    }

    




    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    protected function validateLogin(Request $request): void
    {
        $email = $request->input('email');
        $request->merge(['email' => is_string($email) ? mb_strtolower(trim($email)) : null]);
        $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['bail', 'required', 'string', new StrongPassword],
        ]);
    }

    protected function credentials(Request $request): array
    {
        return $request->only('email', 'password') + ['status' => 'active'];
    }

    protected function sendFailedLoginResponse(Request $request)
    {
        throw ValidationException::withMessages([
            $this->username() => ['البريد الإلكتروني أو كلمة المرور غير صحيحة.'],
        ]);
    }
}
