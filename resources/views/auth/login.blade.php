<x-guest-layout>
    <div class="mb-7">
        <span class="inline-flex rounded-full bg-yellow-100 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-yellow-800">Staff sign in</span>
        <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Welcome back</h1>
        <p class="mt-1 text-sm text-slate-500">Sign in to open your role-based workspace.</p>
    </div>

    <x-auth-session-status class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input id="email" class="mt-1.5 block w-full rounded-lg border-blue-200 focus:border-blue-500 focus:ring-blue-500" type="email" name="email" :value="old('email')" placeholder="you@hotel.test" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="mt-1.5 block w-full rounded-lg border-blue-200 focus:border-blue-500 focus:ring-blue-500"
                          type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-4 flex items-center justify-between">
            <label for="remember_me" class="inline-flex items-center gap-2 text-sm text-slate-600">
                <input id="remember_me" type="checkbox" class="rounded border-blue-300 text-blue-600 shadow-sm focus:ring-blue-500" name="remember">
                {{ __('Remember me') }}
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm font-semibold text-blue-600 hover:text-blue-700" href="{{ route('password.request') }}">
                    {{ __('Forgot password?') }}
                </a>
            @endif
        </div>

        <x-primary-button class="mt-6 flex w-full justify-center rounded-lg bg-blue-600 py-2.5 text-sm font-semibold normal-case tracking-normal text-white hover:bg-blue-500 focus:ring-blue-300">
            {{ __('Log in') }}
        </x-primary-button>

        <div class="mt-6 rounded-xl border border-emerald-100 bg-emerald-50 p-3 text-xs text-emerald-800">
            <span class="font-bold">Demo accounts</span>
            <div class="mt-2 grid gap-1">
                <div><span class="font-semibold">Admin</span> · <span class="font-mono">admin@hotel.test / Admin@12345</span></div>
                <div><span class="font-semibold">Manager</span> · <span class="font-mono">manager@hotel.test / Demo@12345</span></div>
                <div><span class="font-semibold">Front desk</span> · <span class="font-mono">receptionist@hotel.test / Demo@12345</span></div>
                <div><span class="font-semibold">Housekeeping</span> · <span class="font-mono">housekeeper@hotel.test / Demo@12345</span></div>
                <div><span class="font-semibold">Maintenance</span> · <span class="font-mono">maintenance@hotel.test / Demo@12345</span></div>
            </div>
        </div>
    </form>

    <p class="mt-6 border-t border-slate-100 pt-5 text-sm text-slate-500">
        Booking a stay?
        <a href="{{ route('guest.login') }}" class="font-semibold text-blue-600 hover:text-blue-800">Go to the guest portal</a>
    </p>
</x-guest-layout>
