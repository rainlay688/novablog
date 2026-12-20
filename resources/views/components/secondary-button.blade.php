<button {{ $attributes->merge(['type' => 'button', 'class' => 'chip font-semibold']) }}>
    {{ $slot }}
</button>
