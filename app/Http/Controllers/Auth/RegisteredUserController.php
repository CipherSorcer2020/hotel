<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Guests;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the guest registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Create a guest account and link it to the matching guest profile.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $nameParts = preg_split('/\s+/', trim($validated['name']), 2) ?: [$validated['name']];

        $user = DB::transaction(function () use ($validated, $nameParts): User {
            $guest = Guests::firstOrCreate(
                ['email' => $validated['email']],
                [
                    'first_name' => $nameParts[0],
                    'last_name' => $nameParts[1] ?? '',
                ]
            );

            return User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'guest',
                'guest_id' => $guest->id,
            ]);
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('guest.portal')->with('status', 'Welcome to Anna Hotel. Your guest account is ready.');
    }
}
