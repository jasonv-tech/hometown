<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    /**
     * Show login form
     */
    public function showLoginForm(Request $request): RedirectResponse|View
    {
        if ($request->user() !== null && $this->actor($request)->isAdmin()) {
            return to_route('dashboard');
        }

        return view('admin.login');
    }

    /**
     * Handle admin login
     */
    public function login(Request $request): RedirectResponse
    {
        $this->normalizeEmailInput($request);
        Validator::validate($request->all(), [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user instanceof User || ! Hash::check(Typed::string($request->password), $user->password)) {
            return back()->withErrors([
                'email' => 'Invalid credentials.',
            ])->withInput();
        }

        if (! $user->isAdmin()) {
            return back()->withErrors([
                'email' => 'You do not have admin access.',
            ])->withInput();
        }

        if (! $user->is_active) {
            return back()->withErrors([
                'email' => 'Your account has been deactivated.',
            ])->withInput();
        }

        Auth::login($user, $request->boolean('remember'));

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
