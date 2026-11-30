<x-portal-auth-layout>
    <div class="mb-7">
        <span class="inline-flex rounded-full bg-yellow-100 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-yellow-800">Guest portal</span>
        <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Create your account</h1>
        <p class="mt-1 text-sm text-slate-500">Use the email from your booking to see your stays right away.</p>
    </div>

    <form method="POST" action="{{ route('guest.register.store') }}">
        @csrf

        <div>
            <x-input-label for="name" :value="__('Full name')" />
            <x-text-input id="name" class="mt-1.5 block w-full rounded-lg border-blue-200 focus:border-blue-500 focus:ring-blue-500" type="text" name="name" :value="old('name')" placeholder="Emily Carter" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input id="email" class="mt-1.5 block w-full rounded-lg border-blue-200 focus:border-blue-500 focus:ring-blue-500" type="email" name="email" :value="old('email')" placeholder="you@example.com" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="mt-1.5 block w-full rounded-lg border-blue-200 focus:border-blue-500 focus:ring-blue-500" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm password')" />
            <x-text-input id="password_confirmation" class="mt-1.5 block w-full rounded-lg border-blue-200 focus:border-blue-500 focus:ring-blue-500" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('guest.login') }}" class="text-sm font-semibold text-blue-600 hover:text-blue-800">
                {{ __('Already have an account?') }}
            </a>

            <x-primary-button class="rounded-lg bg-blue-600 hover:bg-blue-500 focus:ring-blue-500">
                {{ __('Create account') }}
            </x-primary-button>
        </div>
    </form>

    <p class="mt-7 border-t border-slate-100 pt-5 text-sm text-slate-500">
        Hotel staff?
        <a href="{{ route('login') }}" class="font-semibold text-blue-600 hover:text-blue-800">Open the staff workspace</a>
    </p>
</x-portal-auth-layout>
