<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center rounded-full px-5 py-2.5 font-semibold text-sm text-white bg-red-700 hover:bg-red-800 hover:text-white dark:hover:text-white']) }}>
    {{ $slot }}
</button>
