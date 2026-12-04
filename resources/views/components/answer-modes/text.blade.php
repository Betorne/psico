@props(['question', 'model', 'value' => null, 'seed' => null])

@php
    $config = $question->resolvedConfig();
    $min = max(0, (int) ($config['min'] ?? 0));
    $max = max(1, (int) ($config['max'] ?? 2000));
@endphp

<flux:textarea
    wire:model="{{ $model }}"
    rows="4"
    placeholder="Escribe tu respuesta..."
/>

<flux:text class="mt-2 text-xs text-zinc-500">
    Entre {{ $min }} y {{ $max }} caracteres.
</flux:text>
