<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GuestAuthController extends Controller
{
    /**
     * Display the guest portal login view.
     */
    public function showLogin(): View
    {
        return view('guest.auth.login');
    }

    /**
     * Handle an incoming guest authentication request.
     *
     * @throws ValidationException
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        if (! $request->user()?->isGuest()) {
            $this->logoutStaffFromGuestSignIn($request);

            throw ValidationException::withMessages([
                'email' => 'Please use the staff sign in page for staff accounts.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('guest.portal', absolute: false));
    }

    /**
     * Clear a staff session that tried to use the guest sign in form.
     */
    private function logoutStaffFromGuestSignIn(Request $request): void
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();
    }
}
