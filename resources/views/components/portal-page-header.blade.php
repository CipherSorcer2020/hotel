@props(['eyebrow', 'title', 'description', 'active' => ''])

<x-portal-shell :title="$title" :active="$active">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-700 via-blue-600 to-emerald-500 px-6 py-7 text-white shadow-xl shadow-blue-200/50 sm:px-8">
        <div class="absolute -right-10 -top-16 h-56 w-56 rounded-full bg-yellow-400/25 blur-2xl"></div>
        <div class="relative">
            <span class="inline-flex rounded-full bg-yellow-400 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-blue-950">
                {{ $eyebrow }}
            </span>
            <h1 class="mt-4 text-3xl font-bold tracking-tight sm:text-4xl">{{ $title }}</h1>
            <p class="mt-2 max-w-2xl text-sm text-blue-50">{{ $description }}</p>
        </div>
    </section>

    <div class="mt-6">
        {{ $slot }}
    </div>
</x-portal-shell>
