<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 bg-ink-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-ink-700 focus:bg-ink-700 active:bg-ink-800 focus:outline-none focus:ring-2 focus:ring-ink-500 focus:ring-offset-2 disabled:opacity-50 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
