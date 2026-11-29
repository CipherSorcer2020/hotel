<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 font-semibold text-sm text-white border border-transparent shadow-sm hover:bg-blue-500 focus:bg-blue-700 active:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-300 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
