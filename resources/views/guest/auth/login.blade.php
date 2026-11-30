<x-portal-auth-layout>
    <div class="mb-7">
        <span class="inline-flex rounded-full bg-yellow-100 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-yellow-800">Guest portal</span>
        <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Welcome back</h1>
        <p class="mt-1 text-sm text-slate-500">Sign in to see your stays, bills and requests.</p>
    </div>

    <x-auth-session-status class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm" :status="session('status')" />

    <form method="POST" action="{{ route('guest.login.store') }}">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input id="email" class="mt-1.5 block w-full rounded-lg border-blue-200 focus:border-blue-500 focus:ring-blue-500" type="email" name="email" :value="old('email')" placeholder="you@example.com" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="mt-1.5 block w-full rounded-lg border-blue-200 focus:border-blue-500 focus:ring-blue-500" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-4 flex items-center">
            <input id="remember_me" type="checkbox" class="rounded border-blue-300 text-blue-600 focus:ring-blue-500" name="remember">
            <label for="remember_me" class="ms-2 text-sm text-slate-600">{{ __('Remember me') }}</label>
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            @if (Route::has('password.request'))
                <a class="text-sm font-semibold text-blue-600 hover:text-blue-800" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="rounded-lg bg-blue-600 hover:bg-blue-500 focus:ring-blue-500">
                {{ __('Sign in to portal') }}
            </x-primary-button>
        </div>
    </form>

    <div class="mt-7 space-y-2 border-t border-slate-100 pt-5 text-sm">
        <p class="text-slate-500">
            New here?
            <a href="{{ route('guest.register') }}" class="font-semibold text-blue-600 hover:text-blue-800">Create a guest account</a>
        </p>
        <p class="text-slate-500">
            Hotel staff?
            <a href="{{ route('login') }}" class="font-semibold text-blue-600 hover:text-blue-800">Open the staff workspace</a>
        </p>
        <p class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">
            Demo guest: <span class="font-semibold text-slate-700">emily.carter@example.com</span> / <span class="font-semibold text-slate-700">Guest@12345</span>
        </p>
    </div>
</x-portal-auth-layout>
